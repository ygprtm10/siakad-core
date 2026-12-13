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
        'learning_system',
        'short_summary',
        'default_scholarship_id',
        'registration_type_id',
        'is_fee_waived',
        'is_promo',
        'is_kipk',
        'promo_label',
        'form_fee_override',
        'description',
        'benefits',
        'requirements',
        'selection_schedule',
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
            'is_promo' => 'boolean',
            'is_kipk' => 'boolean',
            'form_fee_override' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the live registration status ('open', 'upcoming', or 'closed') for this track
     * against a specific wave or its latest active compatible wave.
     */
    public function resolveLiveStatus(?AdmissionWave $wave = null): string
    {
        if ($wave !== null) {
            return $wave->resolveScheduleStatus();
        }

        $matchingWave = AdmissionWave::query()
            ->active()
            ->when(
                $this->degree_level !== null,
                fn (Builder $query) => $query->where(function (Builder $sub): void {
                    $sub->whereNull('degree_level')
                        ->orWhere('degree_level', $this->degree_level);
                }),
            )
            ->orderByDesc('end_date')
            ->first();

        return $matchingWave?->resolveScheduleStatus() ?? 'closed';
    }

    /**
     * Determine whether this track qualifies as a KIP-Kuliah pathway.
     */
    public function isKipkTrack(): bool
    {
        return $this->is_kipk || $this->type === AdmissionTrackType::KipK;
    }

    /**
     * Determine whether this track should be highlighted in Promo & Tuition pages.
     */
    public function isPromotionalTrack(): bool
    {
        return $this->is_promo
            || $this->isKipkTrack()
            || $this->type === AdmissionTrackType::Scholarship
            || ($this->defaultScholarship !== null && $this->defaultScholarship->is_active);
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
