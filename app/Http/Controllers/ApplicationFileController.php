<?php

namespace App\Http\Controllers;

use App\Models\EiaApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ApplicationFileController extends Controller
{
    /**
     * Streams a stored file to the owner or to Admin / Super Admin.
     * Add ?download=1 to force a download instead of opening it in the browser.
     */
    public function __invoke(Request $request, EiaApplication $application, string $type, ?int $id = null)
    {
        $user = $request->user();
        abort_unless(! $user->isUser() || $application->user_id === $user->id, 403);

        $path = match ($type) {
            'stamp' => $application->proponent_stamp_path,
            'signature' => $application->proponent_signature_path,
            'document' => $application->documents()->findOrFail($id)->file_path,
            'disclosure' => $application->disclosures()->findOrFail($id)->disclosure_letter,
            'disclosure-document' => (function () use ($application, $id) {
                $disclosure = $application->disclosures()->findOrFail($id);

                return $disclosure->disclosure_document ?: $disclosure->disclosure_letter;
            })(),
            'disclosure-evidence' => $application->disclosures()
                ->whereHas('evidences', fn ($query) => $query->whereKey($id))
                ->firstOrFail()
                ->evidences()
                ->findOrFail($id)
                ->file_path,
            'pre-approval' => $application->technicalReviews()->findOrFail($id)->pre_approval_document,
            'payment-receipt' => $application->technicalReviews()->findOrFail($id)->payment_receipt,
            'technical-report' => $application->technicalReviews()->findOrFail($id)->technical_report,
            'technical-review' => $application->technicalReviews()->findOrFail($id)->technical_review_letter,
            'certificate' => $application->finalCertificate?->final_certificate,
            'review' => $application->reviews()->findOrFail($id)->file_path,
            default => null,
        };

        abort_if(blank($path), 404);

        // Files may sit on the private disk or the public one, depending on how they were saved
        $disk = collect(['local', 'public'])->first(fn (string $name) => Storage::disk($name)->exists($path));

        abort_unless($disk, 404, 'This file is missing from storage.');

        return $request->boolean('download')
            ? Storage::disk($disk)->download($path)
            : Storage::disk($disk)->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}