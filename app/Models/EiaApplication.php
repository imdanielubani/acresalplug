<?php

namespace App\Models;

use App\Enums\ApplicationPhase;
use App\Enums\ApplicationStatus;
use App\Enums\ApplicationType;
use App\Enums\ReviewType;
use App\Enums\StateScope;
use App\Models\Concerns\TracksUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class EiaApplication extends Model
{
    use SoftDeletes, TracksUsers;

    protected $table = 'eia_applications';

    protected $fillable = [
        'reference_no',
        'user_id',
        'application_type',
        'review_type',
        'title',
        'project_name',
        'proponent_email',
        'proponent_phone',
        'proponent_address',
        'project_address',
        'state_scope',
        'description',
        'raw_material_source',
        'sector',
        'lifespan',
        'applicant_name',
        'applicant_phone',
        'applicant_address',
        'proponent_designation',
        'proponent_stamp_path',
        'proponent_signature_path',
        'current_phase',
        'status',
        'submitted_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'application_type' => ApplicationType::class,
            'review_type' => ReviewType::class,
            'state_scope' => StateScope::class,
            'current_phase' => ApplicationPhase::class,
            'status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function isAcresal(): bool
    {
        return $this->application_type === ApplicationType::Acresal;
    }

    public function isOthers(): bool
    {
        return ($this->application_type ?? ApplicationType::Others) === ApplicationType::Others;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            EiaCategory::class,
            'application_categories',
            'eia_application_id',
            'eia_category_id'
        );
    }

    public function states(): BelongsToMany
    {
        return $this->belongsToMany(
            State::class,
            'application_states',
            'eia_application_id',
            'state_id'
        );
    }

    public function lgas(): BelongsToMany
    {
        return $this->belongsToMany(
            Lga::class,
            'application_lgas',
            'eia_application_id',
            'lga_id'
        );
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'eia_application_id');
    }

    public function disclosures(): HasMany
    {
        return $this->hasMany(Disclosure::class, 'eia_application_id');
    }

    public function technicalReviews(): HasMany
    {
        return $this->hasMany(TechnicalReview::class, 'eia_application_id');
    }

    public function finalCertificate(): HasOne
    {
        return $this->hasOne(FinalCertificate::class, 'eia_application_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'eia_application_id');
    }
}