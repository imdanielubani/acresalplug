<?php

namespace App\Models;

use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinalCertificate extends Model
{
    use TracksUsers;

    protected $table = 'final_certificates';

    protected $fillable = [
        'eia_application_id',
        'final_certificate',
        'certificate_number',
        'issued_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(EiaApplication::class, 'eia_application_id');
    }
}