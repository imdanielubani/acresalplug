<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationPhase;
use App\Enums\ApplicationStatus;
use App\Enums\ApplicationType;
use App\Enums\StateScope;
use App\Models\ActivityLog;
use App\Models\DocumentType;
use App\Models\EiaApplication;
use App\Models\EiaCategory;
use App\Models\Lga;
use App\Models\State;
use App\Services\WorkflowNotifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EiaApplicationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isBackOffice = ! $user->isUser();

        $applications = EiaApplication::query()
            ->when(! $isBackOffice, fn ($query) => $query->where('user_id', $user->id))
            ->when($request->filled('search'), function ($query) use ($request, $isBackOffice) {
                $term = '%'.$request->string('search')->trim().'%';

                $query->where(function ($q) use ($term, $isBackOffice) {
                    $q->where('title', 'like', $term)
                        ->orWhere('project_name', 'like', $term)
                        ->orWhere('reference_no', 'like', $term);

                    if ($isBackOffice) {
                        $q->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term));
                    }
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->with(['user', 'categories', 'states'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('applications.index', compact('applications', 'isBackOffice'));
    }

    public function create(Request $request)
    {
        $profile = $request->user()->profile;

        if (! $profile || ! $profile->isComplete()) {
            return redirect()
                ->route('profile.setup')
                ->with('status', 'Please complete your applicant profile before submitting an application.');
        }

        $categories = EiaCategory::where('is_active', true)->orderBy('name')->get();
        $states = State::orderBy('name')->get();
        $lgas = Lga::orderBy('name')->get(['id', 'state_id', 'name']);
        $documentTypes = DocumentType::active()->get();

        return view('applications.create', compact('categories', 'states', 'lgas', 'documentTypes', 'profile'));
    }

    public function store(Request $request, WorkflowNotifier $notifier)
    {
        $user = $request->user();
        $profile = $user->profile;

        if (! $profile || ! $profile->isComplete()) {
            return redirect()
                ->route('profile.setup')
                ->with('status', 'Please complete your applicant profile before submitting an application.');
        }

        $documentTypes = DocumentType::active()->get();

        $rules = [
            'application_type' => ['required', Rule::enum(ApplicationType::class)],
            'title' => ['required', 'string', 'max:255'],
            'proponent_email' => ['required', 'email', 'max:255'],
            'proponent_phone' => ['required', 'string', 'max:40'],
            'proponent_address' => ['required', 'string', 'max:1000'],
            'proponent_designation' => ['required', 'string', 'max:255'],
            'project_name' => ['required', 'string', 'max:255'],
            'project_address' => ['required', 'string', 'max:1000'],
            'state_scope' => ['required', Rule::enum(StateScope::class)],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'exists:eia_categories,id'],
            'state_ids' => ['required', 'array', 'min:1'],
            'state_ids.*' => ['integer', 'exists:states,id'],
            'lga_ids' => ['required', 'array', 'min:1'],
            'lga_ids.*' => ['integer', 'exists:lgas,id'],
            'description' => ['required', 'string', 'max:5000'],
            'raw_material_source' => ['nullable', 'string', 'max:1000'],
            'sector' => ['required', 'string', 'max:255'],
            'lifespan' => ['required', 'string', 'max:255'],
            'proponent_stamp' => ['required', 'image', 'mimes:png', 'max:2048'],
            'proponent_signature' => ['required', 'image', 'mimes:png', 'max:2048'],
        ];

        $messages = $this->messages();
        $attributes = $this->attributes();

        foreach ($documentTypes as $docType) {
            $key = "documents.{$docType->id}";

            $docRules = ['file', 'mimes:pdf', 'max:10240'];
            array_unshift($docRules, $docType->is_required ? 'required' : 'nullable');
            $rules[$key] = $docRules;

            $attributes[$key] = $docType->name;
            $messages["{$key}.required"] = "Upload the {$docType->name} (PDF).";
            $messages["{$key}.mimes"] = "{$docType->name} must be a PDF file.";
            $messages["{$key}.max"] = "{$docType->name} must be 10 MB or smaller.";
            $messages["{$key}.uploaded"] = "{$docType->name} could not be uploaded. It may be larger than the server allows, so try a smaller file.";
        }

        $validated = $request->validate($rules, $messages, $attributes);

        $validLgaIds = Lga::whereIn('id', $validated['lga_ids'])
            ->whereIn('state_id', $validated['state_ids'])
            ->pluck('id')
            ->all();

        if (count($validLgaIds) !== count(array_unique($validated['lga_ids']))) {
            return back()
                ->withInput()
                ->withErrors(['lga_ids' => 'Some selected local governments do not belong to the states you chose. Choose your local governments again.']);
        }

        $storedFiles = [];

        try {
            $application = DB::transaction(function () use ($request, $validated, $documentTypes, $user, $profile, &$storedFiles) {
                $save = function ($file, string $directory) use (&$storedFiles): string {
                    $path = $file->store($directory, 'local');

                    if (! $path) {
                        throw new \RuntimeException("Could not store the file {$file->getClientOriginalName()}.");
                    }

                    return $storedFiles[] = $path;
                };

                $stampPath = $save($request->file('proponent_stamp'), "applications/stamps/{$user->id}");
                $signaturePath = $save($request->file('proponent_signature'), "applications/signatures/{$user->id}");

                $referenceNo = 'ACR-EIA-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

                $applicationType = ApplicationType::from($validated['application_type']);
                $isAcresal = $applicationType->isAcresal();
                $rawMaterialSource = $isAcresal
                    ? null
                    : ($validated['raw_material_source'] ?? null);

                // For ACRESAL, start directly in Disclosure waiting for admin to upload the disclosure document.
                $initialPhase = $isAcresal ? ApplicationPhase::Disclosure : ApplicationPhase::Application;
                $initialStatus = $isAcresal ? ApplicationStatus::AwaitingPreApproval : ApplicationStatus::PendingReview;

                $app = EiaApplication::create([
                    'reference_no' => $referenceNo,
                    'user_id' => $user->id,
                    'application_type' => $applicationType,
                    'review_type' => null,
                    'title' => $validated['title'],
                    'proponent_email' => $validated['proponent_email'],
                    'proponent_phone' => $validated['proponent_phone'],
                    'proponent_address' => $validated['proponent_address'],
                    'proponent_designation' => $validated['proponent_designation'],
                    'project_name' => $validated['project_name'],
                    'project_address' => $validated['project_address'],
                    'state_scope' => $validated['state_scope'],
                    'description' => $validated['description'],
                    'raw_material_source' => $rawMaterialSource,
                    'sector' => $validated['sector'],
                    'lifespan' => $validated['lifespan'],
                    'applicant_name' => $profile->applicant_name,
                    'applicant_phone' => $profile->applicant_phone,
                    'applicant_address' => $profile->applicant_address,
                    'proponent_stamp_path' => $stampPath,
                    'proponent_signature_path' => $signaturePath,
                    'current_phase' => $initialPhase,
                    'status' => $initialStatus,
                    'submitted_at' => now(),
                ]);

                if ($isAcresal) {
                    $app->disclosures()->create([
                        'status' => \App\Enums\SubmissionStatus::Pending,
                    ]);
                }

                $app->categories()->sync($validated['category_ids']);
                $app->states()->sync($validated['state_ids']);
                $app->lgas()->sync($validated['lga_ids']);

                foreach ($documentTypes as $docType) {
                    $file = $request->file("documents.{$docType->id}");
                    if ($file) {
                        $path = $save($file, "applications/{$app->id}/documents");

                        $app->documents()->create([
                            'document_type_id' => $docType->id,
                            'file_path' => $path,
                            'original_name' => $file->getClientOriginalName(),
                        ]);
                    }
                }

                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'application submitted',
                    'subject_type' => $app->getMorphClass(),
                    'subject_id' => $app->id,
                    'description' => "Submitted EIA application {$app->reference_no} ({$app->title}).",
                    'properties' => [
                        'reference_no' => $app->reference_no,
                        'application_type' => $app->application_type?->value,
                        'phase' => $initialPhase->value,
                        'status' => $initialStatus->value,
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);

                return $app;
            });
        } catch (QueryException $e) {
            report($e);
            Storage::disk('local')->delete($storedFiles);

            return back()->withInput()->with('error', $this->describeDatabaseError($e));
        } catch (\Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedFiles);

            return back()->withInput()->with('error', 'We could not save your application because of a problem on our side. Nothing was submitted. Please attach your files again and try once more. If it keeps happening, tell the administrator.');
        }

        $notifier->notifyApplicant(
            application: $application,
            message: $application->isAcresal()
                ? "Your ACRESAL application ({$application->reference_no}) has been submitted. Awaiting admin disclosure document."
                : "Your EIA application ({$application->reference_no}) has been submitted and is awaiting initial review.",
        );

        $notifier->notifyAdmins(
            application: $application,
            message: "{$user->name} submitted a new EIA application ({$application->reference_no} — {$application->title}).",
            actionRequired: true,
            actorId: $user->id,
        );

        return redirect()
            ->route('applications.show', $application)
            ->with('status', "Application {$application->reference_no} submitted.");
    }

    public function show(Request $request, EiaApplication $application)
    {
        abort_unless($application->user_id === $request->user()->id, 403);

        $application->load([
            'categories',
            'states',
            'lgas.state',
            'documents.documentType',
            'disclosures',
            'technicalReviews',
            'finalCertificate',
            'reviews.reviewer',
        ]);

        return view('applications.show', compact('application'));
    }

    private function describeDatabaseError(QueryException $e): string
    {
        if ($e->getCode() === '22001' || str_contains($e->getMessage(), 'Data too long')) {
            if (preg_match("/column '([^']+)'/", $e->getMessage(), $match)) {
                $label = $this->attributes()[$match[1]] ?? 'the '.str_replace('_', ' ', $match[1]).' field';

                return ucfirst($label).' is too long to save. Shorten it and submit again. Nothing was submitted.';
            }

            return 'One of your answers is too long to save. Shorten the longest fields and submit again. Nothing was submitted.';
        }

        return 'We could not save your application because of a database problem. Nothing was submitted. Please attach your files again and try once more. If it keeps happening, tell the administrator.';
    }

    private function messages(): array
    {
        return [
            'application_type.required' => 'Choose whether this application is for ACRESAL or Others.',
            'required' => 'Please fill in :attribute.',
            'max' => ':Attribute is too long. Use :max characters or fewer.',
            'email' => 'Enter a valid email address for :attribute.',
            'category_ids.required' => 'Choose at least one EIA category.',
            'category_ids.min' => 'Choose at least one EIA category.',
            'category_ids.*.exists' => 'One of the selected categories is no longer available. Reload the page and choose again.',
            'state_ids.required' => 'Choose at least one state.',
            'state_ids.min' => 'Choose at least one state.',
            'state_ids.*.exists' => 'One of the selected states was not found. Reload the page and choose again.',
            'lga_ids.required' => 'Choose at least one local government area.',
            'lga_ids.min' => 'Choose at least one local government area.',
            'lga_ids.*.exists' => 'One of the selected local governments was not found. Reload the page and choose again.',
            'state_scope.required' => 'Choose whether the project is in one state or several states.',
            'proponent_stamp.required' => 'Upload your stamp as a PNG image.',
            'proponent_stamp.image' => 'The stamp must be a PNG image.',
            'proponent_stamp.mimes' => 'The stamp must be a PNG image.',
            'proponent_stamp.max' => 'The stamp image must be 2 MB or smaller.',
            'proponent_stamp.uploaded' => 'The stamp could not be uploaded. It may be larger than the server allows, so try a smaller PNG.',
            'proponent_signature.required' => 'Upload your signature as a PNG image.',
            'proponent_signature.image' => 'The signature must be a PNG image.',
            'proponent_signature.mimes' => 'The signature must be a PNG image.',
            'proponent_signature.max' => 'The signature image must be 2 MB or smaller.',
            'proponent_signature.uploaded' => 'The signature could not be uploaded. It may be larger than the server allows, so try a smaller PNG.',
        ];
    }

    private function attributes(): array
    {
        return [
            'application_type' => 'the application type',
            'title' => 'the project title',
            'project_name' => 'the project name',
            'proponent_email' => 'the proponent email',
            'proponent_phone' => 'the proponent phone',
            'proponent_address' => 'the proponent address',
            'proponent_designation' => 'the designation',
            'project_address' => 'the project site address',
            'state_scope' => 'the state scope',
            'description' => 'the project description',
            'raw_material_source' => 'the source of raw materials',
            'sector' => 'the sector',
            'lifespan' => 'the expected lifespan',
            'applicant_name' => 'the applicant name',
            'applicant_phone' => 'the applicant phone',
            'applicant_address' => 'the applicant address',
            'proponent_stamp' => 'the stamp',
            'proponent_signature' => 'the signature',
        ];
    }
}