<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\EiaApplication;
use App\Models\User;
use App\Notifications\AdminApplicationActivity;
use App\Notifications\ApplicationStatusUpdated;
use Illuminate\Support\Facades\Log;
use Throwable;

class WorkflowNotifier
{
    public function notifyApplicant(
        EiaApplication $application,
        string $message,
        ?string $comment = null,
        ?int $reviewId = null,
        ?array $attachment = null,
    ): void {
        $applicant = $application->user;

        if (! $applicant) {
            return;
        }

        try {
            $applicant->notify(new ApplicationStatusUpdated(
                application: $application,
                message: $message,
                comment: $comment,
                reviewId: $reviewId,
                attachment: $attachment,
            ));
        } catch (Throwable $e) {
            Log::warning('Failed to notify applicant for application '.$application->id, [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function notifyAdmins(
        EiaApplication $application,
        string $message,
        bool $actionRequired = false,
        ?string $comment = null,
        ?int $actorId = null,
    ): void {
        $admins = User::query()
            ->where('is_active', true)
            ->whereIn('role', [Role::Admin, Role::SuperAdmin])
            ->when($actorId !== null, fn ($q) => $q->where('id', '!=', $actorId))
            ->get();

        foreach ($admins as $admin) {
            try {
                $admin->notify(new AdminApplicationActivity(
                    application: $application,
                    message: $message,
                    actionRequired: $actionRequired,
                    comment: $comment,
                ));
            } catch (Throwable $e) {
                Log::warning('Failed to notify admin '.$admin->id.' for application '.$application->id, [
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}