@use('App\Enums\ApplicationPhase')
@use('App\Enums\ApplicationStatus')
@extends('layouts.app')

@section('title', $application->reference_no ?? 'Application')
@section('heading', 'Application')

@section('content')
@php
    $ref = $application->reference_no ?? 'Application #'.$application->id;
    $isApplicant = auth()->user()->isUser();
    $phase = $application->current_phase;
    $status = $application->status;

    $statusBadge = [
        'draft' => 'bg-slate-100 text-slate-600',
        'pending_review' => 'bg-amber-50 text-amber-700',
        'declined' => 'bg-red-50 text-red-600',
        'awaiting_pre_approval' => 'bg-indigo-50 text-indigo-700',
        'awaiting_upload' => 'bg-sky-50 text-sky-700',
        'approved' => 'bg-brand-50 text-brand-700',
    ];

    $submissionBadge = [
        'pending' => 'bg-amber-50 text-amber-700',
        'accepted' => 'bg-brand-50 text-brand-700',
        'declined' => 'bg-red-50 text-red-600',
    ];

    $stepStyle = [
        'done' => 'bg-brand-600 text-white',
        'current' => 'bg-brand-50 text-brand-700 ring-2 ring-brand-600',
        'declined' => 'bg-red-50 text-red-600 ring-2 ring-red-500',
        'upcoming' => 'bg-slate-100 text-slate-400',
    ];

    $phaseNames = [
        'eia_application' => 'EIA application',
        'disclosure' => 'Disclosure',
        'technical_review' => 'Technical review',
        'final_certificate' => 'Final certificate',
    ];

    // Secure link to a stored file. Add ?download=1 to force a download.
    $file = fn (string $type, ?int $id = null) => route('applications.file', array_filter(
        ['application' => $application, 'type' => $type, 'id' => $id],
        fn ($value) => $value !== null
    ));

    $fileKind = fn (?string $path) => in_array(strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true) ? 'png' : 'pdf';

    $details = [
        'Project' => [
            ['Project title', $application->title],
            ['Project name', $application->project_name],
            ['Sector or sub-sector', $application->sector],
            ['Expected lifespan', $application->lifespan],
            ['Source of raw materials', $application->raw_material_source, true],
            ['Description', $application->description, true, true],
        ],
        'Classification and location' => [],
        'Proponent' => [
            ['Email', $application->proponent_email],
            ['Phone', $application->proponent_phone],
            ['Designation', $application->proponent_designation],
            ['Address', $application->proponent_address, false, true],
            ['Project site address', $application->project_address, true, true],
        ],
        'EIA consultant' => [
            ['Name', $application->applicant_name],
            ['Phone', $application->applicant_phone],
            ['Address', $application->applicant_address, true],
        ],
    ];

    $appFiles = [];
    if ($application->proponent_stamp_path) {
        $appFiles[] = ['label' => 'Proponent stamp', 'name' => basename($application->proponent_stamp_path), 'url' => $file('stamp'), 'kind' => 'png'];
    }
    if ($application->proponent_signature_path) {
        $appFiles[] = ['label' => 'Proponent signature', 'name' => basename($application->proponent_signature_path), 'url' => $file('signature'), 'kind' => 'png'];
    }
    foreach ($application->documents as $doc) {
        $appFiles[] = ['label' => $doc->documentType->name ?? 'Document', 'name' => $doc->original_name, 'url' => $file('document', $doc->id), 'kind' => 'pdf'];
    }

    $disclosureFiles = [];
    foreach ($application->disclosures as $d) {
        $docPath = $d->disclosure_document ?: $d->disclosure_letter;
        if ($docPath) {
            $disclosureFiles[] = [
                'label' => 'Disclosure document',
                'name' => basename($docPath),
                'url' => $file('disclosure-document', $d->id),
                'kind' => $fileKind($docPath),
            ];
        }
        foreach ($d->evidences as $ev) {
            $disclosureFiles[] = [
                'label' => 'Evidence of disclosure',
                'name' => $ev->original_name ?: basename($ev->file_path),
                'url' => $file('disclosure-evidence', $ev->id),
                'kind' => $fileKind($ev->file_path),
                'status' => $ev->status,
            ];
        }
    }

    $technicalReviewFiles = [];
    foreach ($application->technicalReviews as $t) {
        if ($t->pre_approval_document) {
            $technicalReviewFiles[] = [
                'label' => 'Pre-approval document',
                'name' => basename($t->pre_approval_document),
                'url' => $file('pre-approval', $t->id),
                'kind' => $fileKind($t->pre_approval_document),
            ];
        }
        if ($t->payment_receipt) {
            $technicalReviewFiles[] = [
                'label' => 'Payment receipt',
                'name' => basename($t->payment_receipt),
                'url' => $file('payment-receipt', $t->id),
                'kind' => $fileKind($t->payment_receipt),
                'status' => $t->status,
            ];
        }
        if ($t->technical_report) {
            $technicalReviewFiles[] = [
                'label' => 'Technical report',
                'name' => basename($t->technical_report),
                'url' => $file('technical-report', $t->id),
                'kind' => $fileKind($t->technical_report),
                'status' => $t->status,
            ];
        }
        if ($t->technical_review_letter) {
            $technicalReviewFiles[] = [
                'label' => 'Technical review letter',
                'name' => basename($t->technical_review_letter),
                'url' => $file('technical-review', $t->id),
                'kind' => 'pdf',
                'status' => $t->status,
            ];
        }
    }

    $fileGroups = array_filter([
        'Application' => $appFiles,
        'Disclosure' => $disclosureFiles,
        'Technical review' => $technicalReviewFiles,
        'Final certificate' => $application->finalCertificate ? [[
            'label' => 'Final certificate'.($application->finalCertificate->certificate_number ? ' ('.$application->finalCertificate->certificate_number.')' : ''),
            'name' => basename($application->finalCertificate->final_certificate),
            'url' => $file('certificate'),
            'kind' => 'pdf',
        ]] : [],
    ]);

    $noticeTone = [
        'green' => 'bg-brand-50 text-brand-800',
        'amber' => 'bg-amber-50 text-amber-800',
        'red' => 'bg-red-50 text-red-800',
        'slate' => 'bg-slate-100 text-slate-700',
    ];

    [$tone, $noticeTitle, $noticeText] = match (true) {
        $status === ApplicationStatus::Approved => ['green', 'Approved', 'The final certificate has been issued.'],
        $status === ApplicationStatus::Declined && $isApplicant => ['red', 'Declined', 'A reviewer declined this phase. Read the comment below.'],
        $status === ApplicationStatus::Declined => ['red', 'Declined', 'Waiting for the applicant to resubmit.'],
        $status === ApplicationStatus::AwaitingPreApproval && $phase === ApplicationPhase::Disclosure && $isApplicant => ['amber', 'Disclosure document in progress', 'The reviewing team is preparing your disclosure document. You will be notified once it is sent so you can upload evidence of disclosure.'],
        $status === ApplicationStatus::AwaitingPreApproval && $isApplicant => ['amber', 'Pre-approval in progress', 'The reviewing team is preparing your Technical Review pre-approval document. You will be notified as soon as it is ready so you can upload your payment receipt and technical report.'],
        $status === ApplicationStatus::AwaitingUpload && $phase === ApplicationPhase::Disclosure => ['slate', 'Waiting for the applicant', 'The disclosure document has been sent. Waiting for the applicant to upload evidence of disclosure.'],
        $status === ApplicationStatus::AwaitingUpload && $phase === ApplicationPhase::TechnicalReview => ['slate', 'Waiting for the applicant', 'The pre-approval document has been sent. Waiting for the applicant to upload their payment receipt and technical report.'],
        $status === ApplicationStatus::AwaitingUpload => ['slate', 'Waiting for the applicant', 'The applicant needs to upload the '.strtolower($phase->label()).' document.'],
        $status === ApplicationStatus::PendingReview && $isApplicant => ['amber', 'With the reviewing team', 'You will get an email and a dashboard notification when a decision is made.'],
        default => ['slate', $status->label(), 'No action is needed right now.'],
    };
@endphp

<div class="space-y-4">

    {{-- Header --}}
    <section data-anim class="card">
        <a href="{{ $isApplicant ? route('applications.index') : route('admin.dashboard') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
            {{ $isApplicant ? 'All applications' : 'Back to dashboard' }}
        </a>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-brand-700">{{ $ref }}</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $application->title }}</h2>
                @if ($application->project_name)
                    <p class="mt-1 text-sm text-slate-500">Known as {{ $application->project_name }}</p>
                @endif
            </div>
            <span class="badge self-start px-3.5 py-1.5 text-sm {{ $statusBadge[$status->value] ?? 'bg-slate-100 text-slate-600' }}">{{ $status->label() }}</span>
        </div>

        <dl class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Applicant</dt>
                <dd class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $application->user->name }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Current phase</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $phase->label() }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Submitted</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ ($application->submitted_at ?? $application->created_at)->format('M j, Y') }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Last updated</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $application->updated_at->diffForHumans() }}</dd>
            </div>
        </dl>
    </section>

    {{-- Progress --}}
    <section data-anim class="card">
        <ol class="grid gap-5 sm:grid-cols-4">
            @foreach ($steps as $step)
                <li class="relative flex items-start gap-3 sm:flex-col sm:items-start">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-sm font-bold {{ $stepStyle[$step['state']] }}">
                        @if ($step['state'] === 'done')
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                        @elseif ($step['state'] === 'declined')
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                        @else
                            {{ $loop->iteration }}
                        @endif
                    </span>

                    @unless ($loop->last)
                        <span class="absolute -right-5 left-12 top-[1.05rem] hidden h-0.5 rounded-full sm:block {{ $step['state'] === 'done' ? 'bg-brand-600' : 'bg-slate-200' }}"></span>
                    @endunless

                    <div class="min-w-0">
                        <p class="text-sm font-semibold {{ $step['state'] === 'upcoming' ? 'text-slate-400' : 'text-slate-900' }}">{{ $step['label'] }}</p>
                        <p class="text-xs text-slate-500">
                            {{ match ($step['state']) { 'done' => 'Completed', 'upcoming' => 'Not started', default => $step['note'] } }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="grid gap-4 xl:grid-cols-3">

        {{-- Left: what to do, then the submission --}}
        <div class="min-w-0 space-y-4 xl:col-span-2">

            {{-- Admin: send Disclosure document first --}}
            @if ($canSendDisclosureDocument)
                <section data-anim class="card border border-brand-100">
                    <h3 class="text-base font-semibold text-slate-900">Send disclosure document</h3>
                    <p class="mt-1 text-sm text-slate-500">Upload and send the disclosure document to the applicant first. Once sent, the applicant will be notified and can upload evidence of disclosure as many times as needed until accepted.</p>

                    <form method="POST" action="{{ route('applications.disclosure-document', $application) }}" enctype="multipart/form-data" data-lock class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label for="disclosure_document" class="mb-1.5 block text-sm font-medium text-slate-700">Disclosure document <span class="font-normal text-slate-400">(PDF, PNG, or JPG, up to 10 MB)</span></label>
                            <input id="disclosure_document" name="disclosure_document" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required class="block w-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600 transition file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:border-brand-500">
                            @error('disclosure_document')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="btn w-full py-3.5 text-base sm:w-auto">Send disclosure document and notify applicant</button>
                    </form>
                </section>

            {{-- Admin: send Technical Review pre-approval document first --}}
            @elseif ($canSendPreApproval)
                <section data-anim class="card border border-brand-100">
                    <h3 class="text-base font-semibold text-slate-900">Send Technical Review pre-approval document</h3>
                    <p class="mt-1 text-sm text-slate-500">Upload and send the pre-approval document to the applicant first. Once sent, the applicant will be notified and unlocked to upload their payment receipt and technical report.</p>

                    <form method="POST" action="{{ route('applications.pre-approval', $application) }}" enctype="multipart/form-data" data-lock class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label for="pre_approval_document" class="mb-1.5 block text-sm font-medium text-slate-700">Pre-approval document <span class="font-normal text-slate-400">(PDF, PNG, or JPG, up to 10 MB)</span></label>
                            <input id="pre_approval_document" name="pre_approval_document" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required class="block w-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600 transition file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:border-brand-500">
                            @error('pre_approval_document')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="btn w-full py-3.5 text-base sm:w-auto">Send pre-approval document and notify applicant</button>
                    </form>
                </section>

            {{-- Review: Admin / Super Admin accept or decline --}}
            @elseif ($canReview)
                <section data-anim class="card border border-brand-100">
                    <h3 class="text-base font-semibold text-slate-900">Review the {{ strtolower($phase->label()) }}</h3>
                    <p class="mt-1 text-sm text-slate-500">Accept to move this application to the next phase, or decline to send it back. Your comment is sent to the applicant by email and appears on their dashboard.</p>

                    @if ($phase === ApplicationPhase::Disclosure && $awaiting instanceof \App\Models\Disclosure)
                        <div class="mt-4 space-y-2.5">
                            @if ($awaiting->hasDisclosureDocument())
                                <a href="{{ $file('disclosure-document', $awaiting->id) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4 transition hover:bg-slate-100">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-xs font-bold text-slate-500 ring-1 ring-slate-200">DOC</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-900">Sent disclosure document</span>
                                        <span class="block text-xs text-slate-500">Sent {{ $awaiting->disclosure_sent_at?->format('M j, Y, g:i A') ?? $awaiting->created_at->format('M j, Y, g:i A') }}. Opens in a new tab.</span>
                                    </span>
                                    <span class="text-sm font-semibold text-brand-700">View</span>
                                </a>
                            @endif

                            @foreach ($awaiting->evidences as $ev)
                                <a href="{{ $file('disclosure-evidence', $ev->id) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4 transition hover:bg-slate-100">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-xs font-bold text-slate-500 ring-1 ring-slate-200">EVD</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-900">Evidence of disclosure: {{ $ev->original_name ?: basename($ev->file_path) }}</span>
                                        <span class="block text-xs text-slate-500">Uploaded {{ $ev->created_at->format('M j, Y, g:i A') }}. Opens in a new tab.</span>
                                    </span>
                                    <span class="text-sm font-semibold text-brand-700">View</span>
                                </a>
                            @endforeach
                        </div>
                    @elseif ($phase === ApplicationPhase::TechnicalReview && $awaiting instanceof \App\Models\TechnicalReview)
                        <div class="mt-4 space-y-2.5">
                            @if ($awaiting->pre_approval_document)
                                <a href="{{ $file('pre-approval', $awaiting->id) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4 transition hover:bg-slate-100">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-xs font-bold text-slate-500 ring-1 ring-slate-200">DOC</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-900">Sent pre-approval document</span>
                                        <span class="block text-xs text-slate-500">Sent {{ $awaiting->pre_approval_sent_at?->format('M j, Y, g:i A') ?? $awaiting->created_at->format('M j, Y, g:i A') }}. Opens in a new tab.</span>
                                    </span>
                                    <span class="text-sm font-semibold text-brand-700">View</span>
                                </a>
                            @endif

                            @if ($awaiting->payment_receipt)
                                <a href="{{ $file('payment-receipt', $awaiting->id) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4 transition hover:bg-slate-100">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-xs font-bold text-slate-500 ring-1 ring-slate-200">PAY</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-900">Submitted payment receipt</span>
                                        <span class="block text-xs text-slate-500">Updated {{ $awaiting->updated_at->format('M j, Y, g:i A') }}. Opens in a new tab.</span>
                                    </span>
                                    <span class="text-sm font-semibold text-brand-700">View</span>
                                </a>
                            @endif

                            @if ($awaiting->technical_report)
                                <a href="{{ $file('technical-report', $awaiting->id) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-slate-50 p-4 transition hover:bg-slate-100">
                                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-xs font-bold text-slate-500 ring-1 ring-slate-200">RPT</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-slate-900">Submitted technical report</span>
                                        <span class="block text-xs text-slate-500">Updated {{ $awaiting->updated_at->format('M j, Y, g:i A') }}. Opens in a new tab.</span>
                                    </span>
                                    <span class="text-sm font-semibold text-brand-700">View</span>
                                </a>
                            @endif
                        </div>
                    @endif

                    <form id="review-form" method="POST" action="{{ route('applications.decide', $application) }}" enctype="multipart/form-data" data-lock class="mt-5 space-y-5">
                        @csrf

                        <fieldset>
                            <legend class="mb-2 text-sm font-medium text-slate-700">Your decision</legend>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="cursor-pointer">
                                    <input type="radio" name="decision" value="accepted" required @checked(old('decision') === 'accepted') class="peer sr-only">
                                    <span class="flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                                        Accept
                                    </span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="decision" value="declined" required @checked(old('decision') === 'declined') class="peer sr-only">
                                    <span class="flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:text-red-600 peer-focus-visible:ring-2 peer-focus-visible:ring-red-500">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                        Decline
                                    </span>
                                </label>
                            </div>
                            @error('decision')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div>
                            <label for="comment" class="mb-1.5 block text-sm font-medium text-slate-700">Comment for the applicant</label>
                            <textarea id="comment" name="comment" rows="4" required maxlength="2000" placeholder="Explain your decision or what happens next." class="field resize-y text-base sm:text-sm @error('comment') border-red-300 @enderror">{{ old('comment') }}</textarea>
                            @error('comment')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="file" class="mb-1.5 block text-sm font-medium text-slate-700">Supporting file <span class="font-normal text-slate-400">(optional, PDF, PNG or JPG, up to 10 MB)</span></label>
                            <input id="file" name="file" type="file" accept=".pdf,.png,.jpg,.jpeg" class="block w-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600 transition file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:border-brand-500">
                            @error('file')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" data-review-submit class="btn w-full py-3.5 text-base sm:w-auto">Save decision and notify applicant</button>
                    </form>
                </section>

            {{-- Issue the final certificate --}}
            @elseif ($canIssue)
                <section data-anim class="card border border-brand-100">
                    <h3 class="text-base font-semibold text-slate-900">Issue the final certificate</h3>
                    <p class="mt-1 text-sm text-slate-500">All phases are accepted. Upload the certificate to complete this application. The applicant is notified by email and on their dashboard.</p>

                    <form method="POST" action="{{ route('applications.issue', $application) }}" enctype="multipart/form-data" data-lock class="mt-5 space-y-5">
                        @csrf

                        <div>
                            <label for="certificate" class="mb-1.5 block text-sm font-medium text-slate-700">Certificate <span class="font-normal text-slate-400">(PDF, up to 10 MB)</span></label>
                            <input id="certificate" name="certificate" type="file" accept=".pdf,application/pdf" required class="block w-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600 transition file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:border-brand-500">
                            @error('certificate')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="certificate_number" class="mb-1.5 block text-sm font-medium text-slate-700">Certificate number <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="certificate_number" name="certificate_number" type="text" value="{{ old('certificate_number') }}" maxlength="100" class="field text-base sm:text-sm">
                        </div>

                        <div>
                            <label for="comment" class="mb-1.5 block text-sm font-medium text-slate-700">Comment for the applicant</label>
                            <textarea id="comment" name="comment" rows="3" required maxlength="2000" class="field resize-y text-base sm:text-sm @error('comment') border-red-300 @enderror">{{ old('comment') }}</textarea>
                            @error('comment')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="btn w-full py-3.5 text-base sm:w-auto">Issue certificate and notify applicant</button>
                    </form>
                </section>

            {{-- Applicant uploads the next document(s) --}}
            @elseif ($canUpload)
                <section data-anim class="card border border-brand-100">
                    @if ($phase === ApplicationPhase::Disclosure)
                        <h3 class="text-base font-semibold text-slate-900">Upload evidence of disclosure</h3>
                        <p class="mt-1 text-sm text-slate-500">Review the disclosure document below, then upload one or more evidence of disclosure files (PDF, PNG, or JPG, up to 10 MB each). You can upload as many files as needed until your disclosure is accepted.</p>

                        @if ($latestDisclosure?->hasDisclosureDocument())
                            @php $discDocPath = $latestDisclosure->disclosure_document ?: $latestDisclosure->disclosure_letter; @endphp
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-brand-50/70 p-4 ring-1 ring-brand-100">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-xs font-bold text-brand-700 ring-1 ring-brand-200">DOC</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900">Disclosure document</p>
                                        <p class="truncate text-xs text-slate-600">{{ basename($discDocPath) }}</p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ $file('disclosure-document', $latestDisclosure->id) }}" target="_blank" rel="noopener" class="rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 transition hover:bg-brand-50">View</a>
                                    <a href="{{ $file('disclosure-document', $latestDisclosure->id) }}?download=1" class="rounded-xl bg-brand-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">Download</a>
                                </div>
                            </div>
                        @endif

                        @if ($lastDecline)
                            <div class="mt-4 rounded-2xl bg-red-50 p-4 text-sm text-red-800">
                                <p class="font-semibold">{{ $lastDecline->reviewer->name }} declined your last Disclosure review:</p>
                                <p class="mt-1 whitespace-pre-line">{{ $lastDecline->comment }}</p>
                                @if ($lastDecline->file_path)
                                    <a href="{{ $file('review', $lastDecline->id) }}" target="_blank" rel="noopener" class="mt-2 inline-block font-semibold underline">View attached file</a>
                                @endif
                                <p class="mt-2 text-xs font-medium text-red-700">You can upload additional evidence of disclosure below.</p>
                            </div>
                        @endif

                        @if ($latestDisclosure?->evidences?->isNotEmpty())
                            <div class="mt-4 rounded-2xl bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Uploaded evidence ({{ $latestDisclosure->evidences->count() }})</p>
                                <ul class="mt-2 divide-y divide-slate-200/70">
                                    @foreach ($latestDisclosure->evidences as $ev)
                                        <li class="flex items-center justify-between gap-3 py-2 text-sm">
                                            <span class="truncate font-medium text-slate-800">{{ $ev->original_name ?: basename($ev->file_path) }}</span>
                                            <a href="{{ $file('disclosure-evidence', $ev->id) }}" target="_blank" rel="noopener" class="shrink-0 text-xs font-semibold text-brand-700 hover:underline">View</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('applications.submit', $application) }}" enctype="multipart/form-data" data-lock class="mt-5 space-y-4">
                            @csrf
                            <div>
                                <label for="evidence" class="mb-1.5 block text-sm font-medium text-slate-700">Evidence of disclosure file(s) <span class="font-normal text-slate-400">(PDF, PNG, or JPG, up to 10 MB each — multiple allowed)</span></label>
                                <input id="evidence" name="evidence[]" type="file" multiple accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required class="block w-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600 transition file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:border-brand-500">
                                @error('evidence')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                                @error('evidence.*')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="btn w-full py-3.5 text-base sm:w-auto">Upload evidence and send for review</button>
                        </form>
                    @elseif ($phase === ApplicationPhase::TechnicalReview)
                        <h3 class="text-base font-semibold text-slate-900">Upload your payment receipt and technical report</h3>
                        <p class="mt-1 text-sm text-slate-500">Review the pre-approval document below, then upload both your payment receipt and technical report (PDF, PNG, or JPG, up to 10 MB each).</p>

                        @if ($latestTechnicalReview?->pre_approval_document)
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-brand-50/70 p-4 ring-1 ring-brand-100">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-xs font-bold text-brand-700 ring-1 ring-brand-200">DOC</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900">Pre-approval document</p>
                                        <p class="truncate text-xs text-slate-600">{{ basename($latestTechnicalReview->pre_approval_document) }}</p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ $file('pre-approval', $latestTechnicalReview->id) }}" target="_blank" rel="noopener" class="rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 transition hover:bg-brand-50">View</a>
                                    <a href="{{ $file('pre-approval', $latestTechnicalReview->id) }}?download=1" class="rounded-xl bg-brand-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-brand-700">Download</a>
                                </div>
                            </div>
                        @endif

                        @if ($lastDecline)
                            <div class="mt-4 rounded-2xl bg-red-50 p-4 text-sm text-red-800">
                                <p class="font-semibold">{{ $lastDecline->reviewer->name }} declined your last Technical Review submission:</p>
                                <p class="mt-1 whitespace-pre-line">{{ $lastDecline->comment }}</p>
                                @if ($lastDecline->file_path)
                                    <a href="{{ $file('review', $lastDecline->id) }}" target="_blank" rel="noopener" class="mt-2 inline-block font-semibold underline">View attached file</a>
                                @endif
                                <p class="mt-2 text-xs font-medium text-red-700">Please re-upload both your payment receipt and technical report below.</p>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('applications.submit', $application) }}" enctype="multipart/form-data" data-lock class="mt-5 space-y-4">
                            @csrf
                            <div>
                                <label for="payment_receipt" class="mb-1.5 block text-sm font-medium text-slate-700">Payment receipt <span class="font-normal text-slate-400">(PDF, PNG, or JPG, up to 10 MB)</span></label>
                                <input id="payment_receipt" name="payment_receipt" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required class="block w-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600 transition file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:border-brand-500">
                                @error('payment_receipt')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="technical_report" class="mb-1.5 block text-sm font-medium text-slate-700">Technical report <span class="font-normal text-slate-400">(PDF, PNG, or JPG, up to 10 MB)</span></label>
                                <input id="technical_report" name="technical_report" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" required class="block w-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3 text-sm text-slate-600 transition file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:border-brand-500">
                                @error('technical_report')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="btn w-full py-3.5 text-base sm:w-auto">Upload and send for review</button>
                        </form>
                    @endif
                </section>

            {{-- Nothing to do: say where things stand --}}
            @else
                <section data-anim class="rounded-3xl p-5 sm:p-6 {{ $noticeTone[$tone] }}">
                    <h3 class="text-base font-semibold">{{ $noticeTitle }}</h3>
                    <p class="mt-1 text-sm opacity-90">{{ $noticeText }}</p>

                    @if ($lastDecline)
                        <div class="mt-4 rounded-2xl bg-white/70 p-4 text-sm">
                            <p class="font-semibold">{{ $lastDecline->reviewer->name }} said:</p>
                            <p class="mt-1 whitespace-pre-line">{{ $lastDecline->comment }}</p>
                            @if ($lastDecline->file_path)
                                <a href="{{ $file('review', $lastDecline->id) }}" target="_blank" rel="noopener" class="mt-2 inline-block font-semibold underline">View attached file</a>
                            @endif
                        </div>
                    @endif

                    @if ($status === ApplicationStatus::Approved && $application->finalCertificate)
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ $file('certificate') }}" target="_blank" rel="noopener" class="btn">View certificate</a>
                            <a href="{{ $file('certificate') }}?download=1" class="inline-flex items-center justify-center rounded-full bg-white px-6 py-3 text-sm font-semibold text-brand-700 transition hover:bg-brand-50">Download</a>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Submission details --}}
            <section data-anim class="card">
                <h3 class="text-base font-semibold text-slate-900">Submission details</h3>

                <div class="mt-5">
                    @foreach ($details as $groupTitle => $items)
                        <div class="{{ $loop->first ? '' : 'mt-6 border-t border-slate-100 pt-6' }}">
                            <h4 class="text-sm font-semibold text-slate-900">{{ $groupTitle }}</h4>

                            @if ($groupTitle === 'Classification and location')
                                <div class="mt-3 space-y-4">
                                    <div>
                                        <p class="text-xs text-slate-500">EIA categories</p>
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @forelse ($application->categories as $category)
                                                <span class="badge bg-brand-50 text-brand-700">{{ $category->name }}</span>
                                            @empty
                                                <span class="text-sm text-slate-500">None selected</span>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500">{{ $application->state_scope->label() }}</p>
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @forelse ($application->states as $state)
                                                <span class="badge bg-slate-100 text-slate-700">{{ $state->name }}</span>
                                            @empty
                                                <span class="text-sm text-slate-500">None selected</span>
                                            @endforelse
                                        </div>
                                    </div>
                                    @if ($application->lgas->isNotEmpty())
                                        <details class="rounded-2xl bg-slate-50 p-4">
                                            <summary class="cursor-pointer text-sm font-medium text-slate-700">{{ $application->lgas->count() }} local government {{ \Illuminate\Support\Str::plural('area', $application->lgas->count()) }}</summary>
                                            <div class="mt-3 flex flex-wrap gap-1.5">
                                                @foreach ($application->lgas as $lga)
                                                    <span class="badge bg-white text-slate-700 ring-1 ring-slate-200">{{ $lga->name }}</span>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif
                                </div>
                            @else
                                <dl class="mt-3 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                                    @foreach ($items as $item)
                                        @php [$label, $value, $full, $multiline] = array_pad($item, 4, false); @endphp
                                        @continue(blank($value))
                                        <div class="{{ $full ? 'sm:col-span-2' : '' }}">
                                            <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                            <dd class="mt-0.5 break-words text-sm text-slate-900 {{ $multiline ? 'whitespace-pre-line leading-relaxed' : '' }}">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Right: files and decisions --}}
        <div class="min-w-0 space-y-4">

            <section data-anim class="card">
                <h3 class="text-base font-semibold text-slate-900">Files</h3>

                @forelse ($fileGroups as $groupName => $items)
                    <div class="{{ $loop->first ? 'mt-3' : 'mt-5 border-t border-slate-100 pt-5' }}">
                        <h4 class="text-sm font-semibold text-slate-900">{{ $groupName }}</h4>
                        <ul class="mt-1 divide-y divide-slate-100">
                            @foreach ($items as $item)
                                <li class="flex items-center gap-3 py-3">
                                    @if ($item['kind'] === 'png')
                                        <img src="{{ $item['url'] }}" alt="{{ $item['label'] }}" loading="lazy" class="h-10 w-10 shrink-0 rounded-xl bg-white object-contain ring-1 ring-slate-200">
                                    @else
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-xs font-bold text-slate-500">PDF</span>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $item['label'] }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $item['name'] }}</p>
                                        @isset($item['status'])
                                            <span class="badge mt-1 {{ $submissionBadge[$item['status']->value] }}">{{ $item['status']->label() }}</span>
                                        @endisset
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1">
                                        <a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="rounded-xl px-3 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50">View</a>
                                        <a href="{{ $item['url'] }}?download=1" class="rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" aria-label="Download {{ $item['label'] }}">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No files attached.</p>
                @endforelse
            </section>

            <section data-anim class="card">
                <h3 class="text-base font-semibold text-slate-900">Decisions and comments</h3>

                <ol class="relative mt-5 space-y-6 border-l border-slate-200 pl-6">
                    @forelse ($application->reviews as $review)
                        <li class="relative">
                            <span class="absolute -left-[1.95rem] top-1.5 h-3 w-3 rounded-full ring-4 ring-white {{ $review->decision->value === 'accepted' ? 'bg-brand-600' : 'bg-red-500' }}"></span>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge {{ $review->decision->value === 'accepted' ? 'bg-brand-50 text-brand-700' : 'bg-red-50 text-red-600' }}">{{ $review->decision->label() }}</span>
                                <span class="text-sm font-semibold text-slate-900">{{ $phaseNames[$review->reviewable_type] ?? 'Review' }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $review->reviewer->name }}, {{ $review->reviewer->role->label() }} on {{ $review->created_at->format('M j, Y, g:i A') }}
                            </p>
                            <p class="mt-2 whitespace-pre-line rounded-2xl bg-slate-50 p-3 text-sm text-slate-700">{{ $review->comment }}</p>
                            @if ($review->file_path)
                                <a href="{{ $file('review', $review->id) }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                    View attached file
                                </a>
                            @endif
                        </li>
                    @empty
                        <li class="-ml-6 py-4 pl-6 text-sm text-slate-500">No decisions yet. Reviewer comments will appear here.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
</div>

<script>
(() => {
    // The review button changes to match the decision
    const review = document.getElementById('review-form');
    if (review) {
        const button = review.querySelector('[data-review-submit]');
        review.querySelectorAll('input[name="decision"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                const accept = radio.value === 'accepted';
                button.textContent = accept ? 'Accept and notify applicant' : 'Decline and notify applicant';
                button.classList.toggle('bg-red-600', !accept);
                button.classList.toggle('hover:bg-red-700', !accept);
                button.classList.toggle('shadow-red-600/25', !accept);
            });
        });
    }

    // Stop a second tap from submitting twice while files upload
    document.querySelectorAll('form[data-lock]').forEach((form) => {
        form.addEventListener('submit', () => {
            setTimeout(() => {
                form.querySelectorAll('button[type="submit"]').forEach((btn) => {
                    btn.disabled = true;
                    btn.textContent = 'Saving...';
                    btn.classList.add('opacity-70', 'cursor-not-allowed');
                });
            }, 0);
        });
    });

    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });
})();
</script>
@endsection