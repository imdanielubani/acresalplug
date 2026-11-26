<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Review extends Model
{
    protected $table = 'reviews';

    protected $fillable = [
        'eia_application_id',
        'reviewable_type',
        'reviewable_id',
        'reviewer_id',
        'decision',
        'comment',
        'file_path',
    ];

    protected function casts(): array
    {
        return [
            'decision' => ReviewDecision::class,
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(EiaApplication::class, 'eia_application_id');
    }

    // The thing being reviewed: EiaApplication, Disclosure or TechnicalReview
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}