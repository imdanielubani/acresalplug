<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class State extends Model
{
    protected $table = 'states';

    protected $fillable = ['name'];

    public function lgas(): HasMany
    {
        return $this->hasMany(Lga::class, 'state_id');
    }

    public function applications(): BelongsToMany
    {
        return $this->belongsToMany(
            EiaApplication::class,
            'application_states',
            'state_id',
            'eia_application_id'
        );
    }
}