<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TechnicalReview extends Model
{
    use TracksUsers;

    protected $table = 'technical_reviews';

    protected $fillable = [
        'eia_application_id',
        'technical_review_letter',
        'pre_approval_document',
        'pre_approval_sent_at',
        'payment_receipt',
        'technical_report',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'pre_approval_sent_at' => 'datetime',
        ];
    }
    
    public function hasPreApprovalDocument(): bool
    {
        return filled($this->pre_approval_document);
    }

    public function hasApplicantSubmission(): bool
    {
        return filled($this->payment_receipt) && filled($this->technical_report);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(EiaApplication::class, 'eia_application_id');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }
}