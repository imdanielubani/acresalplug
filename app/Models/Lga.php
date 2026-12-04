<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lga extends Model
{
    protected $table = 'lgas';

    protected $fillable = ['state_id', 'name'];

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function applications(): BelongsToMany
    {
        return $this->belongsToMany(
            EiaApplication::class,
            'application_lgas',
            'lga_id',
            'eia_application_id'
        );
    }
}