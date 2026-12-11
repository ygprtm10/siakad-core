<?php

namespace App\Models\Admission;

use App\Enums\AdmissionTrackType;
use App\Models\Finance\Scholarship;
use App\Models\Reference\RegistrationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Admission entry track configuration (Regular, Scholarship, KIP-K).
 */
class AdmissionTrack extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_tracks';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'type',
        'degree_level',
        'short_summary',
        'default_scholarship_id',
        'registration_type_id',
        'is_fee_waived',
        'form_fee_override',
        'description',
        'brochure_url',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AdmissionTrackType::class,
            'is_fee_waived' => 'boolean',
            'form_fee_override' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the effective registration form fee for this track in a given admission wave.
     */
    public function resolveEffectiveFormFee(AdmissionWave $wave): float
    {
        if ($this->is_fee_waived) {
            return 0.0;
        }

        $gross = $this->form_fee_override !== null
            ? (float) $this->form_fee_override
            : (float) $wave->registration_fee;

        $gross = max(0.0, round($gross, 2));
        $scholarship = $this->defaultScholarship;

        if ($scholarship !== null && $scholarship->is_active) {
            $discount = $scholarship->calculateDiscount($gross);

            return max(0.0, round($gross - $discount, 2));
        }

        return $gross;
    }

    /**
     * Configure activity logging options for admission tracks.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the default scholarship associated with this track, if any.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function defaultScholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class, 'default_scholarship_id');
    }

    /**
     * Get the Neo Feeder registration type associated with this track.
     *
     * @return BelongsTo<RegistrationType, $this>
     */
    public function registrationType(): BelongsTo
    {
        return $this->belongsTo(RegistrationType::class, 'registration_type_id');
    }

    /**
     * Get applicants registered through this track.
     *
     * @return HasMany<Applicant, $this>
     */
    public function applicants(): HasMany
    {
        return $this->hasMany(Applicant::class, 'admission_track_id');
    }

    /**
     * Scope query to active tracks.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
