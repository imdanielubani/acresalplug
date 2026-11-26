<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationPhase;
use App\Enums\ApplicationStatus;
use App\Enums\ReviewDecision;
use App\Enums\SubmissionStatus;
use App\Models\EiaApplication;
use App\Models\Review;
use App\Notifications\ApplicationStatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApplicationWorkflowController extends Controller
{
    private const PHASES = [
        ApplicationPhase::Application,
        ApplicationPhase::Disclosure,
        ApplicationPhase::TechnicalReview,
        ApplicationPhase::Certificate,
    ];

    /** Application page, for the owner and for Admin / Super Admin. */
    public function show(Request $request, EiaApplication $application)
    {
        $user = $request->user();
        abort_unless(! $user->isUser() || $application->user_id === $user->id, 403);

        $application->load([
            'user',
            'categories',
            'states',
            'lgas',
            'documents.documentType',
            'disclosures' => fn ($query) => $query->latest('id'),
            'technicalReviews' => fn ($query) => $query->latest('id'),
            'finalCertificate',
            'reviews' => fn ($query) => $query->with('reviewer')->latest('id'),
        ]);

        $phase = $application->current_phase;
        $status = $application->status;

        // Progress through the four phases
        $currentIndex = array_search($phase, self::PHASES, true);
        $currentIndex = $currentIndex === false ? count(self::PHASES) : $currentIndex;

        $steps = collect(self::PHASES)->map(fn (ApplicationPhase $step, int $i) => [
            'label' => $step->label(),
            'state' => match (true) {
                $i < $currentIndex => 'done',
                $i === $currentIndex && $status === ApplicationStatus::Declined => 'declined',
                $i === $currentIndex => 'current',
                default => 'upcoming',
            },
            'note' => $i === $currentIndex ? $status->label() : null,
        ]);

        // The submission an Admin is being asked to decide on
        $awaiting = match ($phase) {
            ApplicationPhase::Application => $application,
            ApplicationPhase::Disclosure => $application->disclosures->first(),
            ApplicationPhase::TechnicalReview => $application->technicalReviews->first(),
            default => null,
        };

        $pending = $status === ApplicationStatus::PendingReview;
        $canReview = ! $user->isUser() && $pending && $awaiting !== null;
        $canIssue = ! $user->isUser() && $pending && $phase === ApplicationPhase::Certificate;
        $canUpload = $user->isUser()
            && in_array($phase, [ApplicationPhase::Disclosure, ApplicationPhase::TechnicalReview], true)
            && in_array($status, [ApplicationStatus::AwaitingUpload, ApplicationStatus::Declined], true);

        $lastDecline = $status === ApplicationStatus::Declined
            ? $application->reviews->firstWhere('decision', ReviewDecision::Declined)
            : null;

        return view('applications.show', compact(
            'application', 'steps', 'awaiting', 'canReview', 'canIssue', 'canUpload', 'lastDecline'
        ));
    }

    /** Admin / Super Admin: accept or decline the current phase. */
    public function decide(Request $request, EiaApplication $application): RedirectResponse
    {
        $phase = $application->current_phase;

        if ($application->status !== ApplicationStatus::PendingReview
            || ! in_array($phase, [ApplicationPhase::Application, ApplicationPhase::Disclosure, ApplicationPhase::TechnicalReview], true)) {
            return back()->with('error', 'This application is not waiting for a decision.');
        }

        $data = $request->validate([
            'decision' => ['required', Rule::enum(ReviewDecision::class)],
            'comment' => ['required', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ], [
            'comment.required' => 'Add a comment so the applicant knows the reason for your decision.',
        ]);

        $reviewable = match ($phase) {
            ApplicationPhase::Application => $application,
            ApplicationPhase::Disclosure => $application->disclosures()->latest('id')->first(),
            ApplicationPhase::TechnicalReview => $application->technicalReviews()->latest('id')->first(),
            default => null,
        };

        if (! $reviewable) {
            return back()->with('error', 'There is nothing to review yet.');
        }

        $decision = ReviewDecision::from($data['decision']);
        $accepted = $decision === ReviewDecision::Accepted;
        $next = $phase->next();
        $uploadedFile = $request->file('file');
        $path = $uploadedFile?->store("applications/{$application->id}/reviews", 'local');

        $review = DB::transaction(function () use ($application, $reviewable, $decision, $accepted, $next, $data, $path, $request) {
            $createdReview = Review::create([
                'eia_application_id' => $application->id,
                'reviewable_type' => $reviewable->getMorphClass(),
                'reviewable_id' => $reviewable->getKey(),
                'reviewer_id' => $request->user()->id,
                'decision' => $decision,
                'comment' => $data['comment'],
                'file_path' => $path,
            ]);

            // Disclosure and technical review uploads carry their own status
            if (! $reviewable instanceof EiaApplication) {
                $reviewable->update([
                    'status' => $accepted ? SubmissionStatus::Accepted : SubmissionStatus::Declined,
                ]);
            }

            $application->update($accepted
                ? [
                    'current_phase' => $next,
                    // After technical review, an Admin still has to issue the certificate
                    'status' => $next === ApplicationPhase::Certificate
                        ? ApplicationStatus::PendingReview
                        : ApplicationStatus::AwaitingUpload,
                ]
                : ['status' => ApplicationStatus::Declined]);

            return $createdReview;
        });

        $label = $phase->label();

        $message = $accepted
            ? "Your application \"{$application->title}\" passed the {$label} phase. ".match ($next) {
                ApplicationPhase::Disclosure => 'Please upload your disclosure letter.',
                ApplicationPhase::TechnicalReview => 'Please upload your technical review letter.',
                default => 'Your final certificate is now being prepared.',
            }
            : "Your {$label} for \"{$application->title}\" was declined. Read the reviewer's comment and resubmit.";

        $attachment = $path
            ? [
                'type' => 'review',
                'id' => $review->id,
                'name' => $uploadedFile?->getClientOriginalName() ?? basename($path),
            ]
            : null;

        $this->notifyApplicant($application, $message, $data['comment'], $review->id, $attachment);

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Decision saved. The applicant has been notified.');
    }

    /** Applicant: upload the disclosure or technical review letter. */
    public function submit(Request $request, EiaApplication $application): RedirectResponse
    {
        abort_unless($application->user_id === $request->user()->id, 403);

        $phase = $application->current_phase;

        $allowed = in_array($phase, [ApplicationPhase::Disclosure, ApplicationPhase::TechnicalReview], true)
            && in_array($application->status, [ApplicationStatus::AwaitingUpload, ApplicationStatus::Declined], true);

        if (! $allowed) {
            return back()->with('error', 'You cannot upload a document for this application right now.');
        }

        $request->validate([
            'letter' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'letter.required' => 'Choose a PDF to upload.',
            'letter.mimes' => 'The file must be a PDF.',
            'letter.max' => 'The file must be 10 MB or smaller.',
        ]);

        $path = $request->file('letter')->store("applications/{$application->id}/{$phase->value}", 'local');

        DB::transaction(function () use ($application, $phase, $path) {
            if ($phase === ApplicationPhase::Disclosure) {
                $application->disclosures()->create([
                    'disclosure_letter' => $path,
                    'status' => SubmissionStatus::Pending,
                ]);
            } else {
                $application->technicalReviews()->create([
                    'technical_review_letter' => $path,
                    'status' => SubmissionStatus::Pending,
                ]);
            }

            $application->update(['status' => ApplicationStatus::PendingReview]);
        });

        $this->notifyApplicant(
            $application,
            "We received your {$phase->label()} document for \"{$application->title}\". A reviewer will look at it shortly."
        );

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Uploaded. Your document is now with the reviewing team.');
    }

    /** Admin / Super Admin: upload the final certificate and close the application. */
    public function issue(Request $request, EiaApplication $application): RedirectResponse
    {
        if ($application->current_phase !== ApplicationPhase::Certificate
            || $application->status !== ApplicationStatus::PendingReview) {
            return back()->with('error', 'This application is not ready for a certificate.');
        }

        $data = $request->validate([
            'certificate' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'comment' => ['required', 'string', 'max:2000'],
        ], [
            'certificate.required' => 'Upload the certificate as a PDF.',
            'certificate.mimes' => 'The certificate must be a PDF.',
            'comment.required' => 'Add a comment for the applicant.',
        ]);

        $uploadedCert = $request->file('certificate');
        $path = $uploadedCert->store("applications/{$application->id}/certificate", 'local');

        DB::transaction(function () use ($application, $data, $path, $request) {
            $certificate = $application->finalCertificate()->create([
                'final_certificate' => $path,
                'certificate_number' => $data['certificate_number'] ?? null,
                'issued_at' => now(),
            ]);

            Review::create([
                'eia_application_id' => $application->id,
                'reviewable_type' => $certificate->getMorphClass(),
                'reviewable_id' => $certificate->getKey(),
                'reviewer_id' => $request->user()->id,
                'decision' => ReviewDecision::Accepted,
                'comment' => $data['comment'],
            ]);

            $application->update([
                'current_phase' => ApplicationPhase::Completed,
                'status' => ApplicationStatus::Approved,
            ]);
        });

        $this->notifyApplicant(
            $application,
            "Your application \"{$application->title}\" is approved and your final certificate has been issued.",
            $data['comment'],
            null,
            [
                'type' => 'certificate',
                'name' => $uploadedCert->getClientOriginalName(),
            ]
        );

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Certificate issued. The applicant has been notified.');
    }

    /** A mail or notification failure must never undo a saved decision. */
    private function notifyApplicant(
        EiaApplication $application,
        string $message,
        ?string $comment = null,
        ?int $reviewId = null,
        ?array $attachment = null,
    ): void {
        try {
            $application->user->notify(
                new ApplicationStatusUpdated($application->fresh(), $message, $comment, $reviewId, $attachment)
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}