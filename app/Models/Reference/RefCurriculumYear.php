<?php

namespace App\Models\Reference;

use App\Models\Academic\Course;
use App\Models\Academic\CurriculumLevelCreditLimit;
use App\Models\Academic\CurriculumLevelEvaluationRule;
use App\Models\Academic\CurriculumLevelGradeScale;
use App\Models\Academic\CurriculumLevelGraduationPredicate;
use App\Models\Academic\CurriculumMandatoryElectiveGroup;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\UniversityCpl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for Curriculum Years (Tahun Kurikulum / SEVIMA ms_thnkurikulum).
 */
class RefCurriculumYear extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_curriculum_years';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'year',
        'start_date',
        'end_date',
        'effective_academic_period_id',
        'description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'effective_academic_period_id' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for curriculum years.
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
     * Get the academic period when this curriculum year takes effect (Mulai Berlaku).
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function effectiveAcademicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'effective_academic_period_id');
    }

    /**
     * Get general CPLs (CPL Umum — University and Faculty levels) scoped to this curriculum year.
     *
     * @return HasMany<UniversityCpl, $this>
     */
    public function generalCpls(): HasMany
    {
        return $this->hasMany(UniversityCpl::class, 'curriculum_year', 'year');
    }

    /**
     * Get catalog courses belonging to this curriculum year.
     *
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'curriculum_year', 'year');
    }

    /**
     * Get study program curricula belonging to this curriculum year.
     *
     * @return HasMany<StudyProgramCurriculum, $this>
     */
    public function studyProgramCurricula(): HasMany
    {
        return $this->hasMany(StudyProgramCurriculum::class, 'curriculum_year', 'year');
    }

    /**
     * Get mandatory elective course group mappings belonging to this curriculum year.
     *
     * @return HasMany<CurriculumMandatoryElectiveGroup, $this>
     */
    public function mandatoryElectiveCourseGroups(): HasMany
    {
        return $this->hasMany(CurriculumMandatoryElectiveGroup::class, 'curriculum_year', 'year');
    }

    /**
     * Get level-scoped grade scales belonging to this curriculum year.
     *
     * @return HasMany<CurriculumLevelGradeScale, $this>
     */
    public function levelGradeScales(): HasMany
    {
        return $this->hasMany(CurriculumLevelGradeScale::class, 'curriculum_year', 'year');
    }

    /**
     * Get level-scoped credit limits belonging to this curriculum year.
     *
     * @return HasMany<CurriculumLevelCreditLimit, $this>
     */
    public function levelCreditLimits(): HasMany
    {
        return $this->hasMany(CurriculumLevelCreditLimit::class, 'curriculum_year', 'year');
    }

    /**
     * Get level-scoped graduation predicates belonging to this curriculum year.
     *
     * @return HasMany<CurriculumLevelGraduationPredicate, $this>
     */
    public function levelGraduationPredicates(): HasMany
    {
        return $this->hasMany(CurriculumLevelGraduationPredicate::class, 'curriculum_year', 'year');
    }

    /**
     * Get level-scoped evaluation rules belonging to this curriculum year.
     *
     * @return HasMany<CurriculumLevelEvaluationRule, $this>
     */
    public function levelEvaluationRules(): HasMany
    {
        return $this->hasMany(CurriculumLevelEvaluationRule::class, 'curriculum_year', 'year');
    }

    /**
     * Get formatted short start date (e.g. "1 Sep 2026").
     */
    public function getShortStartDateAttribute(): ?string
    {
        return $this->start_date?->locale(app()->getLocale())->translatedFormat('j M Y');
    }

    /**
     * Get formatted short end date (e.g. "28 Feb 2027").
     */
    public function getShortEndDateAttribute(): ?string
    {
        return $this->end_date?->locale(app()->getLocale())->translatedFormat('j M Y');
    }

    /**
     * Get formatted full start date (e.g. "1 September 2026").
     */
    public function getFullStartDateAttribute(): ?string
    {
        return $this->start_date?->locale(app()->getLocale())->translatedFormat('j F Y');
    }

    /**
     * Get formatted full end date (e.g. "28 Februari 2027").
     */
    public function getFullEndDateAttribute(): ?string
    {
        return $this->end_date?->locale(app()->getLocale())->translatedFormat('j F Y');
    }
}
