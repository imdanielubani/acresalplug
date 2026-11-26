<?php

namespace App\Enums;

enum ApplicationPhase: string
{
    case Application = 'application';
    case Disclosure = 'disclosure';
    case TechnicalReview = 'technical_review';
    case Certificate = 'certificate';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'EIA Application',
            self::Disclosure => 'Disclosure',
            self::TechnicalReview => 'Technical Review',
            self::Certificate => 'Final Certificate',
            self::Completed => 'Completed',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Application => self::Disclosure,
            self::Disclosure => self::TechnicalReview,
            self::TechnicalReview => self::Certificate,
            self::Certificate => self::Completed,
            self::Completed => null,
        };
    }
}