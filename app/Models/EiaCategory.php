<?php

namespace App\Models;

use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EiaCategory extends Model
{
    use TracksUsers;

    protected $table = 'eia_categories';

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function applications(): BelongsToMany
    {
        return $this->belongsToMany(
            EiaApplication::class,
            'application_categories',
            'eia_category_id',
            'eia_application_id'
        );
    }
}