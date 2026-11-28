<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisclosureEvidence extends Model
{
    use TracksUsers;

    protected $table = 'disclosure_evidences';

    protected $fillable = [
        'disclosure_id',
        'eia_application_id',
        'file_path',
        'original_name',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
        ];
    }

    public function disclosure(): BelongsTo
    {
        return $this->belongsTo(Disclosure::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(EiaApplication::class, 'eia_application_id');
    }
}