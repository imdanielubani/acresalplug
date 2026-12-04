<?php

namespace App\Models;

use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    use TracksUsers;

    protected $table = 'profiles';

    protected $fillable = [
        'user_id',
        'organisation_name',
        'designation',
        'phone',
        'address',
        'applicant_name',
        'applicant_phone',
        'applicant_address',
        'created_by',
        'updated_by',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isComplete(): bool
    {
        return filled($this->organisation_name)
            && filled($this->designation)
            && filled($this->phone)
            && filled($this->address)
            && filled($this->applicant_name)
            && filled($this->applicant_phone)
            && filled($this->applicant_address);
    }
}