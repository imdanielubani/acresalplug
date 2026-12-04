<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';                 // user is still filling it in
    case PendingReview = 'pending_review'; // waiting for admin to accept or decline
    case Declined = 'declined';           // admin declined, user must fix and resubmit
    case AwaitingPreApproval = 'awaiting_pre_approval'; // technical review started, admin must send pre-approval doc first
    case AwaitingUpload = 'awaiting_upload'; // phase accepted, user must upload the next document
    case Approved = 'approved';           // final certificate issued

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingReview => 'Pending',
            self::Declined => 'Declined',
            self::AwaitingPreApproval => 'Awaiting Pre-Approval',
            self::AwaitingUpload => 'Awaiting Upload',
            self::Approved => 'Approved',
        };
    }
}