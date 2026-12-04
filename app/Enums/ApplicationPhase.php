<?php

namespace App\Enums;

enum ApplicationPhase: string
{
    case Application = 'application';
    case Disclosure = 'disclosure';
    
    case PreApprovalFac = 'pre_approval_fac';
    case FinalReport = 'final_report';
    case Certificate = 'certificate';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'EIA Application',
            self::Disclosure => 'Disclosure',
            self::PreApprovalFac => 'Pre-Approval & FAC',
            self::FinalReport => 'Submission of Final Report',
            self::Certificate => 'Final Certificate',
            self::Completed => 'Completed',
        };
    }

    /**
     * Ordered phases for each application type.
     *
     * @return list<self>
     */
    public static function sequence(ApplicationType|string $type): array
    {
        $typeValue = $type instanceof ApplicationType ? $type->value : $type;

        if ($typeValue === ApplicationType::Acresal->value) {
            return [
                self::Application,
                self::Disclosure,
            ];
        }

        return [
            self::Application,
            self::Disclosure,
            self::PreApprovalFac,
            self::FinalReport,
            self::Certificate,
        ];
    }

    public function next(ApplicationType|string $type = ApplicationType::Others): ?self
    {
        $typeValue = $type instanceof ApplicationType ? $type->value : $type;

        if ($typeValue === ApplicationType::Acresal->value) {
            return match ($this) {
                self::Application => self::Disclosure,
                self::Disclosure => self::Completed,
                default => null,
            };
        }

        return match ($this) {
            self::Application => self::Disclosure,
            self::Disclosure => self::PreApprovalFac,
            self::PreApprovalFac => self::FinalReport,
            self::FinalReport => self::Certificate,
            self::Certificate => self::Completed,
            self::Completed => null,
        };
    }

    public function requiresAcceptDecline(ApplicationType|string $type = ApplicationType::Others): bool
    {
        $typeValue = $type instanceof ApplicationType ? $type->value : $type;

        if ($typeValue === ApplicationType::Acresal->value) {
            return false;
        }

        return $this !== self::Completed;
    }
}