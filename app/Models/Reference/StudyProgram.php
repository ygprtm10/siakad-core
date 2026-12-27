<?php

namespace App\Models\Reference;

use App\Models\Academic\ShortSemesterConfig;
use App\Models\Concerns\HasUnitScope;
use App\Models\Gate\UserUnitScope;
use App\Models\User;
use App\Services\Gate\WorkUnitSyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for study programs, protected by study program unit scope.
 */
class StudyProgram extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_study_programs';

    /**
     * Default attribute values for academic and storefront metadata fields.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'degree_level' => 'S1',
        'total_credits' => 144,
        'min_graduation_credits' => 144,
        'min_graduation_gpa' => 2.00,
        'is_active' => true,
        'is_active_in_spmb' => true,
        'is_lptk_registered' => false,
        'is_thesis_required' => true,
        'thesis_type' => 'Skripsi',
        'max_thesis_supervisors' => 2,
        'max_thesis_examiners' => 3,
        'previous_ips_period_mode' => 'active_period',
        'has_custom_grading_scale' => false,
        'is_featured' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'faculty_id',
        'code',
        'name',
        'name_en',
        'short_name',
        'slug',
        'degree_level',
        'established_period_id',
        'establishment_permit_number',
        'establishment_permit_date',
        'degree_title',
        'degree_short_title',
        'degree_title_en',
        'degree_short_title_en',
        'study_duration',
        'total_credits',
        'accreditation',
        'learning_system',
        'short_career_summary',
        'description',
        'curriculum_overview',
        'career_prospects',
        'admission_requirements',
        'tuition_overview',
        'hero_image_path',
        'is_featured',
        'feeder_id',
        'feeder_synced_at',
        'is_active',
        'is_active_in_spmb',
        'is_lptk_registered',
        'head_of_program_name',
        'secretary_of_program_name',
        'min_graduation_credits',
        'min_graduation_gpa',
        'is_thesis_required',
        'thesis_type',
        'transfer_credit_rule',
        'max_thesis_supervisors',
        'max_thesis_examiners',
        'previous_ips_period_mode',
        'has_custom_grading_scale',
        'accreditation_agency',
        'accreditation_rank',
        'accreditation_score',
        'accreditation_decree_number',
        'accreditation_decree_date',
        'accreditation_valid_from',
        'accreditation_valid_until',
        'accreditation_certificate_path',
        'address',
        'phone',
        'email',
        'website',
        'vision',
        'mission',
        'competencies',
        'learning_outcomes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'establishment_permit_date' => 'date',
            'accreditation_decree_date' => 'date',
            'accreditation_valid_from' => 'date',
            'accreditation_valid_until' => 'date',
            'total_credits' => 'integer',
            'min_graduation_credits' => 'integer',
            'min_graduation_gpa' => 'decimal:2',
            'max_thesis_supervisors' => 'integer',
            'max_thesis_examiners' => 'integer',
            'is_featured' => 'boolean',
            'feeder_synced_at' => 'datetime',
            'is_active' => 'boolean',
            'is_active_in_spmb' => 'boolean',
            'is_lptk_registered' => 'boolean',
            'is_thesis_required' => 'boolean',
            'has_custom_grading_scale' => 'boolean',
        ];
    }

    /**
     * Auto-generate a unique URL slug when creating or updating a study program without one.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $program): void {
            if ($program->isDirty('accreditation_rank') && filled($program->accreditation_rank)) {
                $program->accreditation = $program->accreditation_rank;
            }

            if ($program->isDirty('min_graduation_credits') && filled($program->min_graduation_credits)) {
                $program->total_credits = (int) $program->min_graduation_credits;
            }

            if (filled($program->slug)) {
                $program->slug = Str::slug((string) $program->slug);

                return;
            }

            $base = Str::slug($program->name ?: $program->code ?: 'program');
            $candidate = $base;
            $counter = 2;

            while (
                static::query()
                    ->withoutUnitScope()
                    ->where('slug', $candidate)
                    ->when($program->exists, static fn ($q) => $q->whereKeyNot($program->getKey()))
                    ->exists()
            ) {
                $candidate = sprintf('%s-%d', $base, $counter);
                $counter++;
            }

            $program->slug = $candidate;
        });

        static::saved(static function (): void {
            app(WorkUnitSyncService::class)->sync();
        });

        static::deleted(static function (): void {
            app(WorkUnitSyncService::class)->sync();
        });
    }

    /**
     * Return the column name used for unit scope filtering on this model.
     */
    public function getUnitScopeColumn(): string
    {
        return 'id';
    }

    /**
     * Configure activity logging options for study programs.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the parent faculty of this study program.
     *
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'faculty_id');
    }

    /**
     * Get the academic period when this study program was established.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function establishedPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'established_period_id');
    }

    /**
     * Get a formatted display label for the established academic period.
     */
    public function getEstablishedPeriodLabelAttribute(): ?string
    {
        $period = $this->establishedPeriod;

        if (! $period instanceof AcademicPeriod) {
            return null;
        }

        return sprintf('%s — %s', $period->code, $period->name);
    }

    /**
     * Get the formatted SEVIMA study program display label ("{degree_level} - {name}").
     */
    public function getFormattedNameAttribute(): string
    {
        return filled($this->degree_level)
            ? sprintf('%s - %s', $this->degree_level, $this->name)
            : (string) $this->name;
    }

    /**
     * Get the study concentrations belonging to this study program.
     *
     * @return HasMany<RefStudyConcentration, $this>
     */
    public function concentrations(): HasMany
    {
        return $this->hasMany(RefStudyConcentration::class, 'ref_study_program_id');
    }

    /**
     * Get the Short Semester configuration record for this study program.
     *
     * @return HasOne<ShortSemesterConfig, $this>
     */
    public function shortSemesterConfig(): HasOne
    {
        return $this->hasOne(ShortSemesterConfig::class, 'study_program_id');
    }

    /**
     * Supported accreditation agencies for study programs.
     *
     * @return array<string, string>
     */
    public static function accreditationAgencyOptions(): array
    {
        return [
            'BAN-PT' => 'BAN-PT',
            'LAMDIK' => 'LAMDIK',
            'LAMEMBA' => 'LAMEMBA',
            'LAM-PTKes' => 'LAM-PTKes',
            'LAM INFOKOM' => 'LAM INFOKOM',
            'LAM TEKNIK' => 'LAM TEKNIK',
            'LAMSAMA' => 'LAMSAMA',
        ];
    }

    /**
     * Supported accreditation rank options for study programs.
     *
     * @return array<string, string>
     */
    public static function accreditationRankOptions(): array
    {
        return [
            'Unggul' => __('academic.higher_education.study_programs.accreditation_ranks.Unggul'),
            'Baik Sekali' => __('academic.higher_education.study_programs.accreditation_ranks.Baik Sekali'),
            'Baik' => __('academic.higher_education.study_programs.accreditation_ranks.Baik'),
            'A' => __('academic.higher_education.study_programs.accreditation_ranks.A'),
            'B' => __('academic.higher_education.study_programs.accreditation_ranks.B'),
            'C' => __('academic.higher_education.study_programs.accreditation_ranks.C'),
            'Tidak Terakreditasi' => __('academic.higher_education.study_programs.accreditation_ranks.Tidak Terakreditasi'),
        ];
    }

    /**
     * Supported thesis type options for study programs.
     *
     * @return array<string, string>
     */
    public static function thesisTypeOptions(): array
    {
        return [
            'Skripsi' => __('academic.higher_education.study_programs.thesis_types.Skripsi'),
            'Tesis' => __('academic.higher_education.study_programs.thesis_types.Tesis'),
            'Disertasi' => __('academic.higher_education.study_programs.thesis_types.Disertasi'),
            'Tugas Akhir' => __('academic.higher_education.study_programs.thesis_types.Tugas Akhir'),
            'Proyek Akhir' => __('academic.higher_education.study_programs.thesis_types.Proyek Akhir'),
            'Karya Tulis Ilmiah' => __('academic.higher_education.study_programs.thesis_types.Karya Tulis Ilmiah'),
        ];
    }

    /**
     * Supported previous-IPS period calculation modes.
     *
     * @return array<string, string>
     */
    public static function previousIpsPeriodModeOptions(): array
    {
        return [
            'active_period' => __('academic.higher_education.study_programs.previous_ips_modes.active_period'),
            'last_registered_period' => __('academic.higher_education.study_programs.previous_ips_modes.last_registered_period'),
            'previous_semester' => __('academic.higher_education.study_programs.previous_ips_modes.previous_semester'),
        ];
    }

    /**
     * Get unit scope pivot records referencing this study program.
     *
     * @return HasMany<UserUnitScope, $this>
     */
    public function userUnitScopes(): HasMany
    {
        return $this->hasMany(UserUnitScope::class, 'study_program_id');
    }

    /**
     * Get users assigned to manage this study program.
     *
     * @return BelongsToMany<User, $this>
     */
    public function scopedUsers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'gate_user_unit_scopes',
            'study_program_id',
            'user_id',
        )->withTimestamps();
    }
}
