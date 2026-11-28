<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationPhase;
use App\Enums\ApplicationStatus;
use App\Enums\ReviewDecision;
use App\Enums\SubmissionStatus;
use App\Models\Disclosure;
use App\Models\EiaApplication;
use App\Models\Review;
use App\Models\TechnicalReview;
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
            'disclosures' => fn ($query) => $query->with('evidences')->latest('id'),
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

        $latestDisclosure = $application->disclosures->first();
        $latestTechnicalReview = $application->technicalReviews->first();

        // The submission an Admin is being asked to decide on
        $awaiting = match ($phase) {
            ApplicationPhase::Application => $application,
            ApplicationPhase::Disclosure => $latestDisclosure && $latestDisclosure->hasEvidence()
                ? $latestDisclosure
                : null,
            ApplicationPhase::TechnicalReview => $latestTechnicalReview && $latestTechnicalReview->hasApplicantSubmission()
                ? $latestTechnicalReview
                : null,
            default => null,
        };

        $pending = $status === ApplicationStatus::PendingReview;
        $canSendDisclosureDocument = ! $user->isUser()
            && $phase === ApplicationPhase::Disclosure
            && $status === ApplicationStatus::AwaitingPreApproval;
        $canSendPreApproval = ! $user->isUser()
            && $phase === ApplicationPhase::TechnicalReview
            && $status === ApplicationStatus::AwaitingPreApproval;
        $canReview = ! $user->isUser() && $pending && $awaiting !== null;
        $canIssue = ! $user->isUser() && $pending && $phase === ApplicationPhase::Certificate;

        $canUpload = $user->isUser()
            && match ($phase) {
                ApplicationPhase::Disclosure => ($latestDisclosure?->hasDisclosureDocument() ?? false)
                    && in_array($status, [
                        ApplicationStatus::AwaitingUpload,
                        ApplicationStatus::Declined,
                        ApplicationStatus::PendingReview,
                    ], true),
                ApplicationPhase::TechnicalReview => ($latestTechnicalReview?->hasPreApprovalDocument() ?? false)
                    && in_array($status, [ApplicationStatus::AwaitingUpload, ApplicationStatus::Declined], true),
                default => false,
            };

        $lastDecline = $status === ApplicationStatus::Declined
            ? $application->reviews->firstWhere('decision', ReviewDecision::Declined)
            : null;

        return view('applications.show', compact(
            'application',
            'steps',
            'awaiting',
            'latestDisclosure',
            'latestTechnicalReview',
            'canSendDisclosureDocument',
            'canSendPreApproval',
            'canReview',
            'canIssue',
            'canUpload',
            'lastDecline'
        ));
    }

    /** Admin / Super Admin: upload and send the disclosure document to the applicant. */
    public function sendDisclosureDocument(Request $request, EiaApplication $application): RedirectResponse
    {
        if ($application->current_phase !== ApplicationPhase::Disclosure
            || $application->status !== ApplicationStatus::AwaitingPreApproval) {
            return back()->with('error', 'This application is not waiting for a disclosure document.');
        }

        $request->validate([
            'disclosure_document' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ], [
            'disclosure_document.required' => 'Choose a disclosure document (PDF, PNG, or JPG) to send.',
            'disclosure_document.mimes' => 'The disclosure document must be a PDF, PNG, or JPG file.',
            'disclosure_document.max' => 'The disclosure document must be 10 MB or smaller.',
        ]);

        $uploadedDoc = $request->file('disclosure_document');
        $path = $uploadedDoc->store("applications/{$application->id}/disclosure/document", 'local');

        $disclosure = DB::transaction(function () use ($application, $path) {
            $record = $application->disclosures()->latest('id')->first();

            if (! $record) {
                $record = $application->disclosures()->create([
                    'disclosure_document' => $path,
                    'disclosure_sent_at' => now(),
                    'status' => SubmissionStatus::Pending,
                ]);
            } else {
                $record->update([
                    'disclosure_document' => $path,
                    'disclosure_sent_at' => now(),
                    'status' => SubmissionStatus::Pending,
                ]);
            }

            $application->update([
                'status' => ApplicationStatus::AwaitingUpload,
            ]);

            return $record;
        });

        $this->notifyApplicant(
            $application,
            "The disclosure document for \"{$application->title}\" has been sent. You can now upload your evidence of disclosure.",
            null,
            null,
            [
                'type' => 'disclosure-document',
                'id' => $disclosure->id,
                'name' => $uploadedDoc->getClientOriginalName(),
            ]
        );

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Disclosure document sent. The applicant has been notified to upload evidence of disclosure.');
    }

    /** Admin / Super Admin: upload and send the pre-approval document for Technical Review. */
    public function sendPreApproval(Request $request, EiaApplication $application): RedirectResponse
    {
        if ($application->current_phase !== ApplicationPhase::TechnicalReview
            || $application->status !== ApplicationStatus::AwaitingPreApproval) {
            return back()->with('error', 'This application is not waiting for a pre-approval document.');
        }

        $request->validate([
            'pre_approval_document' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ], [
            'pre_approval_document.required' => 'Choose a pre-approval document (PDF, PNG, or JPG) to send.',
            'pre_approval_document.mimes' => 'The pre-approval document must be a PDF, PNG, or JPG file.',
            'pre_approval_document.max' => 'The pre-approval document must be 10 MB or smaller.',
        ]);

        $uploadedDoc = $request->file('pre_approval_document');
        $path = $uploadedDoc->store("applications/{$application->id}/technical_review/pre-approval", 'local');

        $review = DB::transaction(function () use ($application, $path) {
            $technicalReview = $application->technicalReviews()->latest('id')->first();

            if (! $technicalReview) {
                $technicalReview = $application->technicalReviews()->create([
                    'pre_approval_document' => $path,
                    'pre_approval_sent_at' => now(),
                    'status' => SubmissionStatus::Pending,
                ]);
            } else {
                $technicalReview->update([
                    'pre_approval_document' => $path,
                    'pre_approval_sent_at' => now(),
                    'status' => SubmissionStatus::Pending,
                ]);
            }

            $application->update([
                'status' => ApplicationStatus::AwaitingUpload,
            ]);

            return $technicalReview;
        });

        $this->notifyApplicant(
            $application,
            "The pre-approval document for Technical Review on \"{$application->title}\" has been sent. You can now upload your payment receipt and technical report.",
            null,
            null,
            [
                'type' => 'pre-approval',
                'id' => $review->id,
                'name' => $uploadedDoc->getClientOriginalName(),
            ]
        );

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Pre-approval document sent. The applicant has been notified to upload their payment receipt and technical report.');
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

        $hasRequiredSubmission = match (true) {
            $reviewable instanceof Disclosure => $reviewable->hasEvidence(),
            $reviewable instanceof TechnicalReview => $reviewable->hasApplicantSubmission(),
            default => (bool) $reviewable,
        };

        if (! $reviewable || ! $hasRequiredSubmission) {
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

            if (! $reviewable instanceof EiaApplication) {
                $reviewable->update([
                    'status' => $accepted ? SubmissionStatus::Accepted : SubmissionStatus::Declined,
                ]);
            }

            if ($accepted) {
                $nextStatus = match ($next) {
                    ApplicationPhase::Disclosure, ApplicationPhase::TechnicalReview => ApplicationStatus::AwaitingPreApproval,
                    ApplicationPhase::Certificate => ApplicationStatus::PendingReview,
                    default => ApplicationStatus::AwaitingUpload,
                };

                if ($next === ApplicationPhase::Disclosure) {
                    $application->disclosures()->create([
                        'status' => SubmissionStatus::Pending,
                    ]);
                } elseif ($next === ApplicationPhase::TechnicalReview) {
                    $application->technicalReviews()->create([
                        'status' => SubmissionStatus::Pending,
                    ]);
                }

                $application->update([
                    'current_phase' => $next,
                    'status' => $nextStatus,
                ]);
            } else {
                $application->update(['status' => ApplicationStatus::Declined]);
            }

            return $createdReview;
        });

        $label = $phase->label();

        $message = $accepted
            ? "Your application \"{$application->title}\" passed the {$label} phase. ".match ($next) {
                ApplicationPhase::Disclosure => 'Your disclosure document is being prepared so you can upload evidence of disclosure.',
                ApplicationPhase::TechnicalReview => 'Your pre-approval document is being prepared before you upload your payment receipt and technical report.',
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

    /** Applicant: upload evidence of disclosure OR (after pre-approval) payment receipt and technical report. */
    public function submit(Request $request, EiaApplication $application): RedirectResponse
    {
        abort_unless($application->user_id === $request->user()->id, 403);

        $phase = $application->current_phase;

        if ($phase === ApplicationPhase::Disclosure) {
            $disclosure = $application->disclosures()->latest('id')->first();

            $allowed = $disclosure
                && $disclosure->hasDisclosureDocument()
                && in_array($application->status, [
                    ApplicationStatus::AwaitingUpload,
                    ApplicationStatus::Declined,
                    ApplicationStatus::PendingReview,
                ], true);

            if (! $allowed) {
                return back()->with('error', 'Wait for the disclosure document before uploading evidence of disclosure.');
            }

            $request->validate([
                'evidence' => ['required', 'array', 'min:1'],
                'evidence.*' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
            ], [
                'evidence.required' => 'Choose at least one evidence of disclosure file (PDF, PNG, or JPG).',
                'evidence.*.required' => 'Choose a valid evidence file (PDF, PNG, or JPG).',
                'evidence.*.mimes' => 'Each evidence file must be a PDF, PNG, or JPG file.',
                'evidence.*.max' => 'Each evidence file must be 10 MB or smaller.',
            ]);

            $uploadedFiles = $request->file('evidence');
            $storedItems = collect($uploadedFiles)->map(function ($file) use ($application) {
                return [
                    'path' => $file->store("applications/{$application->id}/disclosure/evidence", 'local'),
                    'original_name' => $file->getClientOriginalName(),
                ];
            });

            DB::transaction(function () use ($application, $disclosure, $storedItems) {
                foreach ($storedItems as $item) {
                    $disclosure->evidences()->create([
                        'eia_application_id' => $application->id,
                        'file_path' => $item['path'],
                        'original_name' => $item['original_name'],
                        'status' => SubmissionStatus::Pending,
                    ]);
                }

                $disclosure->update(['status' => SubmissionStatus::Pending]);
                $application->update(['status' => ApplicationStatus::PendingReview]);
            });

            $count = $storedItems->count();
            $noun = $count === 1 ? 'file' : 'files';

            $this->notifyApplicant(
                $application,
                "We received {$count} evidence of disclosure {$noun} for \"{$application->title}\". A reviewer will look at them shortly."
            );

            return redirect()
                ->route('applications.show', $application)
                ->with('status', "Uploaded {$count} evidence of disclosure {$noun}. You can upload more at any time until your disclosure is accepted.");
        }

        $allowed = $phase === ApplicationPhase::TechnicalReview
            && in_array($application->status, [ApplicationStatus::AwaitingUpload, ApplicationStatus::Declined], true);

        if (! $allowed) {
            return back()->with('error', 'You cannot upload a document for this application right now.');
        }

        $technicalReview = $application->technicalReviews()->latest('id')->first();

        if (! $technicalReview || ! $technicalReview->hasPreApprovalDocument()) {
            return back()->with('error', 'Wait for the pre-approval document before uploading your payment receipt and technical report.');
        }

        $request->validate([
            'payment_receipt' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
            'technical_report' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ], [
            'payment_receipt.required' => 'Upload your payment receipt (PDF, PNG, or JPG).',
            'payment_receipt.mimes' => 'The payment receipt must be a PDF, PNG, or JPG file.',
            'payment_receipt.max' => 'The payment receipt must be 10 MB or smaller.',
            'technical_report.required' => 'Upload your technical report (PDF, PNG, or JPG).',
            'technical_report.mimes' => 'The technical report must be a PDF, PNG, or JPG file.',
            'technical_report.max' => 'The technical report must be 10 MB or smaller.',
        ]);

        $receiptPath = $request->file('payment_receipt')
            ->store("applications/{$application->id}/technical_review/receipts", 'local');
        $reportPath = $request->file('technical_report')
            ->store("applications/{$application->id}/technical_review/reports", 'local');

        DB::transaction(function () use ($application, $technicalReview, $receiptPath, $reportPath) {
            $technicalReview->update([
                'payment_receipt' => $receiptPath,
                'technical_report' => $reportPath,
                'status' => SubmissionStatus::Pending,
            ]);

            $application->update(['status' => ApplicationStatus::PendingReview]);
        });

        $this->notifyApplicant(
            $application,
            "We received your payment receipt and technical report for Technical Review on \"{$application->title}\". A reviewer will look at them shortly."
        );

        return redirect()
            ->route('applications.show', $application)
            ->with('status', 'Uploaded. Your payment receipt and technical report are now with the reviewing team.');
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