<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Disclosure extends Model
{
    use TracksUsers;

    protected $table = 'disclosures';

    protected $fillable = [
        'eia_application_id',
        'disclosure_letter',
        'disclosure_document',
        'disclosure_sent_at',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'disclosure_sent_at' => 'datetime',
        ];
    }

    public function hasDisclosureDocument(): bool
    {
        return filled($this->disclosure_document) || filled($this->disclosure_letter);
    }

    public function hasEvidence(): bool
    {
        if ($this->relationLoaded('evidences')) {
            return $this->evidences->isNotEmpty();
        }

        return $this->evidences()->exists();
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(EiaApplication::class, 'eia_application_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(DisclosureEvidence::class)->latest('id');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }
}