<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationPhase;
use App\Enums\ApplicationStatus;
use App\Enums\StateScope;
use App\Models\ActivityLog;
use App\Models\DocumentType;
use App\Models\EiaApplication;
use App\Models\EiaCategory;
use App\Models\Lga;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function create()
    {
        $categories = EiaCategory::where('is_active', true)->orderBy('name')->get();
        $states = State::orderBy('name')->get();
        $lgas = Lga::orderBy('name')->get(['id', 'state_id', 'name']);
        $documentTypes = DocumentType::active()->get();

        return view('applications.create', compact('categories', 'states', 'lgas', 'documentTypes'));
    }

    public function store(Request $request)
    {
        $documentTypes = DocumentType::active()->get();

        $rules = [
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
            'raw_material_source' => ['required', 'string', 'max:1000'],
            'sector' => ['required', 'string', 'max:255'],
            'lifespan' => ['required', 'string', 'max:255'],
            'consultant_name' => ['required', 'string', 'max:255'],
            'consultant_phone' => ['required', 'string', 'max:40'],
            'consultant_address' => ['required', 'string', 'max:1000'],
            'proponent_stamp' => ['required', 'image', 'mimes:png', 'max:2048'],
            'proponent_signature' => ['required', 'image', 'mimes:png', 'max:2048'],
        ];

        foreach ($documentTypes as $docType) {
            $docRules = ['file', 'mimes:pdf', 'max:10240'];
            array_unshift($docRules, $docType->is_required ? 'required' : 'nullable');
            $rules["documents.{$docType->id}"] = $docRules;
        }

        $validated = $request->validate($rules);

        // Ensure every selected LGA belongs to one of the selected states
        $validLgaIds = Lga::whereIn('id', $validated['lga_ids'])
            ->whereIn('state_id', $validated['state_ids'])
            ->pluck('id')
            ->all();

        if (count($validLgaIds) !== count(array_unique($validated['lga_ids']))) {
            return back()
                ->withInput()
                ->withErrors(['lga_ids' => 'Each selected LGA must belong to one of your selected states.']);
        }

        $user = $request->user();

        $application = DB::transaction(function () use ($request, $validated, $documentTypes, $user) {
            $stampPath = $request->file('proponent_stamp')->store("applications/stamps/{$user->id}", 'local');
            $signaturePath = $request->file('proponent_signature')->store("applications/signatures/{$user->id}", 'local');

            $referenceNo = 'ACR-EIA-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

            $app = EiaApplication::create([
                'reference_no' => $referenceNo,
                'user_id' => $user->id,
                'title' => $validated['title'],
                'proponent_email' => $validated['proponent_email'],
                'proponent_phone' => $validated['proponent_phone'],
                'proponent_address' => $validated['proponent_address'],
                'proponent_designation' => $validated['proponent_designation'],
                'project_name' => $validated['project_name'],
                'project_address' => $validated['project_address'],
                'state_scope' => $validated['state_scope'],
                'description' => $validated['description'],
                'raw_material_source' => $validated['raw_material_source'],
                'sector' => $validated['sector'],
                'lifespan' => $validated['lifespan'],
                'consultant_name' => $validated['consultant_name'],
                'consultant_phone' => $validated['consultant_phone'],
                'consultant_address' => $validated['consultant_address'],
                'proponent_stamp_path' => $stampPath,
                'proponent_signature_path' => $signaturePath,
                'current_phase' => ApplicationPhase::Application,
                'status' => ApplicationStatus::PendingReview,
                'submitted_at' => now(),
            ]);

            $app->categories()->sync($validated['category_ids']);
            $app->states()->sync($validated['state_ids']);
            $app->lgas()->sync($validated['lga_ids']);

            foreach ($documentTypes as $docType) {
                $file = $request->file("documents.{$docType->id}");
                if ($file) {
                    $path = $file->store("applications/{$app->id}/documents", 'local');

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
                    'phase' => ApplicationPhase::Application->value,
                    'status' => ApplicationStatus::PendingReview->value,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $app;
        });

        return redirect()
            ->route('applications.show', $application)
            ->with('status', "Application {$application->reference_no} submitted for review.");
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
}