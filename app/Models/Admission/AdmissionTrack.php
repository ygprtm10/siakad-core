<?php

namespace App\Models\Admission;

use App\Enums\AdmissionTrackType;
use App\Models\Finance\Scholarship;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RegistrationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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
        'admission_wave_id',
        'ref_admission_wave_id',
        'ref_admission_track_id',
        'ref_learning_system_id',
        'ref_registration_type_id',
        'code',
        'name',
        'type',
        'degree_level',
        'learning_system',
        'registration_type_label',
        'education_level_label',
        'selection_process_type',
        'start_date',
        'end_date',
        'finalization_end_date',
        'reregistration_start_date',
        'reregistration_end_date',
        'is_paid',
        'va_expiry_days',
        'max_unique_nik',
        'reregistration_reminder_days',
        'max_kipk_points',
        'applicant_code_prefix',
        'applicant_code_digits',
        'exam_number_prefix',
        'exam_number_digits',
        'sort_order',
        'has_concentration',
        'uses_report_card_scoring',
        'allows_referral',
        'max_entry_year',
        'max_graduation_year',
        'min_birth_date',
        'max_birth_date',
        'show_quota',
        'show_pesantren_data',
        'show_selection_score',
        'score_announcement_date',
        'score_announcement_time',
        'acceptance_announcement_date',
        'acceptance_announcement_time',
        'can_edit_biodata',
        'can_change_program',
        'can_choose_same_program',
        'can_choose_same_faculty',
        'allows_voucher',
        'opens_scholarship',
        'generate_selection_invoice_on_finalization',
        'auto_pass_selection',
        'notes',
        'track_detail_info',
        'finalization_info',
        'registration_proof_info',
        'exam_card_location_info',
        'exam_card_lateness_info',
        'exam_card_notes_info',
        'accepted_info',
        'rejected_info',
        'program_types',
        'selection_stages',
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
            'start_date' => 'date',
            'end_date' => 'date',
            'finalization_end_date' => 'date',
            'reregistration_start_date' => 'date',
            'reregistration_end_date' => 'date',
            'is_paid' => 'boolean',
            'va_expiry_days' => 'integer',
            'max_unique_nik' => 'integer',
            'reregistration_reminder_days' => 'integer',
            'max_kipk_points' => 'integer',
            'applicant_code_digits' => 'integer',
            'exam_number_digits' => 'integer',
            'sort_order' => 'integer',
            'has_concentration' => 'boolean',
            'uses_report_card_scoring' => 'boolean',
            'allows_referral' => 'boolean',
            'max_entry_year' => 'integer',
            'max_graduation_year' => 'integer',
            'min_birth_date' => 'date',
            'max_birth_date' => 'date',
            'show_quota' => 'boolean',
            'show_pesantren_data' => 'boolean',
            'show_selection_score' => 'boolean',
            'score_announcement_date' => 'date',
            'acceptance_announcement_date' => 'date',
            'can_edit_biodata' => 'boolean',
            'can_change_program' => 'boolean',
            'can_choose_same_program' => 'boolean',
            'can_choose_same_faculty' => 'boolean',
            'allows_voucher' => 'boolean',
            'opens_scholarship' => 'boolean',
            'generate_selection_invoice_on_finalization' => 'boolean',
            'auto_pass_selection' => 'boolean',
            'program_types' => 'array',
            'selection_stages' => 'array',
            'is_fee_waived' => 'boolean',
            'is_promo' => 'boolean',
            'is_kipk' => 'boolean',
            'form_fee_override' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Auto-generate a unique uppercase track code when creating a registration period without an explicit code.
     */
    protected static function booted(): void
    {
        static::creating(static function (self $track): void {
            if (filled($track->code)) {
                return;
            }

            $base = Str::upper(Str::substr(Str::slug((string) $track->name, '_'), 0, 22)) ?: 'PERIOD';
            $candidate = $base;
            $counter = 2;

            while (static::query()->where('code', $candidate)->exists()) {
                $candidate = Str::substr($base, 0, 25).'_'.$counter;
                $counter++;
            }

            $track->code = $candidate;
        });

        static::saving(static function (self $track): void {
            if ($track->ref_admission_track_id !== null && ($track->isDirty('ref_admission_track_id') || $track->type === null)) {
                $refTrack = RefAdmissionTrack::query()->find($track->ref_admission_track_id);

                if ($refTrack !== null) {
                    if ($track->ref_registration_type_id === null && $refTrack->ref_registration_type_id !== null) {
                        $track->ref_registration_type_id = $refTrack->ref_registration_type_id;
                    }

                    if (! $track->isDirty('type') || $track->type === null) {
                        $fingerprint = Str::upper($refTrack->code.' '.$refTrack->name);

                        if (Str::contains($fingerprint, 'KIP')) {
                            $track->type = AdmissionTrackType::KipK;
                        } elseif (Str::contains($fingerprint, ['BEASISWA', 'PRESTASI', 'TAHFIDZ', 'SCHOLARSHIP'])) {
                            $track->type = AdmissionTrackType::Scholarship;
                        } else {
                            $track->type = AdmissionTrackType::Regular;
                        }
                    }
                }
            }

            if ($track->ref_learning_system_id !== null && ($track->isDirty('ref_learning_system_id') || blank($track->learning_system))) {
                $learningSystem = RefLearningSystem::query()->find($track->ref_learning_system_id);

                if ($learningSystem !== null) {
                    $track->learning_system = $learningSystem->name;
                }
            }

            if ($track->ref_registration_type_id === null && $track->registration_type_id !== null) {
                $track->ref_registration_type_id = $track->registration_type_id;
            }

            if ($track->ref_registration_type_id !== null) {
                $track->registration_type_id = $track->ref_registration_type_id;

                if ($track->isDirty('ref_registration_type_id') || blank($track->registration_type_label)) {
                    $registrationType = RegistrationType::query()->find($track->ref_registration_type_id);

                    if ($registrationType !== null) {
                        $track->registration_type_label = $registrationType->name;
                    }
                }
            }
        });
    }

    /**
     * Resolve effective registration start date (period-level override or parent wave start_date).
     */
    public function resolveStartDate(): ?Carbon
    {
        return $this->start_date ?? $this->resolveWave()?->start_date;
    }

    /**
     * Resolve effective registration end date (period-level override or parent wave end_date).
     */
    public function resolveEndDate(): ?Carbon
    {
        return $this->end_date ?? $this->resolveWave()?->end_date;
    }

    /**
     * Determine whether the application finalization window is still open.
     */
    public function isFinalizationWindowOpen(): bool
    {
        if ($this->finalization_end_date === null) {
            return true;
        }

        return now()->startOfDay()->lessThanOrEqualTo($this->finalization_end_date->copy()->endOfDay());
    }

    /**
     * Determine whether the re-registration window is currently open.
     */
    public function isReregistrationWindowOpen(): bool
    {
        $today = now()->startOfDay();

        if ($this->reregistration_start_date !== null && $today->lt($this->reregistration_start_date->copy()->startOfDay())) {
            return false;
        }

        if ($this->reregistration_end_date !== null && $today->gt($this->reregistration_end_date->copy()->endOfDay())) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether selection acceptance results are currently visible to applicants.
     */
    public function isAcceptanceAnnounced(): bool
    {
        if ($this->acceptance_announcement_date === null) {
            return true;
        }

        $time = filled($this->acceptance_announcement_time)
            ? trim((string) $this->acceptance_announcement_time)
            : '00:00';

        $announcementAt = Carbon::parse($this->acceptance_announcement_date->toDateString().' '.$time);

        return now()->greaterThanOrEqualTo($announcementAt);
    }

    /**
     * Determine whether selection scores are currently visible to applicants.
     */
    public function isScoreVisible(): bool
    {
        if (! $this->show_selection_score) {
            return false;
        }

        if ($this->score_announcement_date === null) {
            return true;
        }

        $time = filled($this->score_announcement_time)
            ? trim((string) $this->score_announcement_time)
            : '00:00';

        $announcementAt = Carbon::parse($this->score_announcement_date->toDateString().' '.$time);

        return now()->greaterThanOrEqualTo($announcementAt);
    }

    /**
     * Format the configured acceptance announcement timestamp for display.
     */
    public function getAcceptanceAnnouncementLabelAttribute(): ?string
    {
        if ($this->acceptance_announcement_date === null) {
            return null;
        }

        $dateLabel = $this->acceptance_announcement_date->translatedFormat('d M Y');

        return filled($this->acceptance_announcement_time)
            ? sprintf('%s %s', $dateLabel, trim((string) $this->acceptance_announcement_time))
            : $dateLabel;
    }

    /**
     * Resolve the associated admission wave, falling back to the latest compatible active wave.
     */
    public function resolveWave(): ?AdmissionWave
    {
        if ($this->relationLoaded('wave') && $this->wave !== null) {
            return $this->wave;
        }

        if ($this->admission_wave_id !== null) {
            return $this->wave()->with('academicPeriod')->first();
        }

        return AdmissionWave::query()
            ->with('academicPeriod')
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
    }

    /**
     * Resolve the live registration status ('open', 'upcoming', or 'closed') for this track
     * against a specific wave or its associated/latest compatible wave.
     */
    public function resolveLiveStatus(?AdmissionWave $wave = null): string
    {
        if ($wave !== null) {
            return $wave->resolveScheduleStatus();
        }

        $startDate = $this->resolveStartDate();
        $endDate = $this->resolveEndDate();

        if ($startDate !== null || $endDate !== null) {
            $today = now()->startOfDay();

            if ($startDate !== null && $today->lt($startDate->copy()->startOfDay())) {
                return 'upcoming';
            }

            if ($endDate !== null && $today->gt($endDate->copy()->endOfDay())) {
                return 'closed';
            }

            return 'open';
        }

        return 'closed';
    }

    /**
     * Determine whether applicants must pay a registration form fee for this period.
     */
    public function isPaidForm(): bool
    {
        if ($this->is_paid === false || $this->is_fee_waived) {
            return false;
        }

        if ($this->form_fee_override !== null) {
            return (float) $this->form_fee_override > 0.0;
        }

        if ($this->relationLoaded('tariffs') && $this->tariffs->isNotEmpty()) {
            return $this->tariffs->contains(
                static fn (AdmissionTrackTariff $tariff): bool => (float) $tariff->amount > 0.0,
            );
        }

        if (! $this->relationLoaded('tariffs') && $this->tariffs()->exists()) {
            return $this->tariffs()->where('amount', '>', 0)->exists();
        }

        $wave = $this->resolveWave();

        return $wave !== null && (float) $wave->registration_fee > 0.0;
    }

    /**
     * Build compact vertical funnel summary lines for the Registration Period table.
     *
     * @return list<string>
     */
    public function getFunnelSummaryLinesAttribute(): array
    {
        return [
            __('spmb.registration_periods.funnel.interests', ['count' => (int) ($this->interests_count ?? 0)]),
            __('spmb.registration_periods.funnel.applicants', ['count' => (int) ($this->applicants_count ?? 0)]),
            __('spmb.registration_periods.funnel.passed', ['count' => (int) ($this->passed_applicants_count ?? 0)]),
            __('spmb.registration_periods.funnel.reregistered', ['count' => (int) ($this->reregistered_applicants_count ?? 0)]),
            __('spmb.registration_periods.funnel.students', ['count' => (int) ($this->enrolled_applicants_count ?? 0)]),
        ];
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
        if ($this->is_paid === false || $this->is_fee_waived) {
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
     * Get the admission wave associated with this registration period track.
     *
     * @return BelongsTo<AdmissionWave, $this>
     */
    public function wave(): BelongsTo
    {
        return $this->belongsTo(AdmissionWave::class, 'admission_wave_id');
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
     * Get the master admission wave reference associated with this registration period.
     *
     * @return BelongsTo<RefAdmissionWave, $this>
     */
    public function refAdmissionWave(): BelongsTo
    {
        return $this->belongsTo(RefAdmissionWave::class, 'ref_admission_wave_id');
    }

    /**
     * Get the master admission track reference associated with this registration period.
     *
     * @return BelongsTo<RefAdmissionTrack, $this>
     */
    public function refAdmissionTrack(): BelongsTo
    {
        return $this->belongsTo(RefAdmissionTrack::class, 'ref_admission_track_id');
    }

    /**
     * Get the master learning system reference associated with this registration period.
     *
     * @return BelongsTo<RefLearningSystem, $this>
     */
    public function refLearningSystem(): BelongsTo
    {
        return $this->belongsTo(RefLearningSystem::class, 'ref_learning_system_id');
    }

    /**
     * Get the master registration type reference associated with this registration period.
     *
     * @return BelongsTo<RegistrationType, $this>
     */
    public function refRegistrationType(): BelongsTo
    {
        return $this->belongsTo(RegistrationType::class, 'ref_registration_type_id');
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
     * Get prospective student interest leads registered for this track.
     *
     * @return HasMany<AdmissionInterest, $this>
     */
    public function interests(): HasMany
    {
        return $this->hasMany(AdmissionInterest::class, 'admission_track_id');
    }

    /**
     * Get program type choice configurations (SEVIMA ms_jenispilihan) for this period.
     *
     * @return HasMany<AdmissionTrackProgramType, $this>
     */
    public function programTypes(): HasMany
    {
        return $this->hasMany(AdmissionTrackProgramType::class, 'admission_track_id');
    }

    /**
     * Get study program distribution settings (quotas, passing grades, NIM prefixes) for this period.
     *
     * @return HasMany<AdmissionTrackStudyProgram, $this>
     */
    public function studyProgramDistributions(): HasMany
    {
        return $this->hasMany(AdmissionTrackStudyProgram::class, 'admission_track_id');
    }

    /**
     * Get registration form tariff configurations for this period.
     *
     * @return HasMany<AdmissionTrackTariff, $this>
     */
    public function tariffs(): HasMany
    {
        return $this->hasMany(AdmissionTrackTariff::class, 'admission_track_id');
    }

    /**
     * Get selection stage configurations (Seleksi Pendaftaran) for this period.
     *
     * @return HasMany<AdmissionTrackSelection, $this>
     */
    public function selections(): HasMany
    {
        return $this->hasMany(AdmissionTrackSelection::class, 'admission_track_id');
    }

    /**
     * Get selection weight compositions (Komposisi Seleksi) for this period.
     *
     * @return HasMany<AdmissionTrackSelectionComposition, $this>
     */
    public function selectionCompositions(): HasMany
    {
        return $this->hasMany(AdmissionTrackSelectionComposition::class, 'admission_track_id');
    }

    /**
     * Get registration requirement configurations (Syarat Pendaftaran) for this period.
     *
     * @return HasMany<AdmissionTrackRequirement, $this>
     */
    public function trackRequirements(): HasMany
    {
        return $this->hasMany(AdmissionTrackRequirement::class, 'admission_track_id');
    }

    /**
     * Get admission questionnaire items configured for this period.
     *
     * @return HasMany<AdmissionTrackQuestionnaire, $this>
     */
    public function questionnaires(): HasMany
    {
        return $this->hasMany(AdmissionTrackQuestionnaire::class, 'admission_track_id');
    }

    /**
     * Get cancelled NIM records associated with this registration period track.
     *
     * @return HasMany<AdmissionCancelledNim, $this>
     */
    public function cancelledNims(): HasMany
    {
        return $this->hasMany(AdmissionCancelledNim::class, 'admission_track_id');
    }

    /**
     * Get document requirements configured for this registration period.
     *
     * @return BelongsToMany<DocumentType, $this>
     */
    public function requiredDocumentTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            DocumentType::class,
            'admission_track_document_types',
            'admission_track_id',
            'document_type_id',
        )->withPivot(['is_required', 'notes'])->withTimestamps();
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
