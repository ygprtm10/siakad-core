<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Study Program Curriculum header (Kurikulum Prodi) scoped per Study Program and Curriculum Year.
 */
class StudyProgramCurriculum extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'study_program_curricula';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_id',
        'curriculum_year',
    ];

    /**
     * Keep curriculum_year trimmed cleanly before persistence.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $curriculum): void {
            $year = trim((string) ($curriculum->curriculum_year ?? ''));
            $curriculum->curriculum_year = $year !== '' ? $year : '2026';
        });
    }

    /**
     * Configure activity logging options for study program curricula.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the owning study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get all curriculum course mappings (both active and inactive).
     *
     * @return HasMany<StudyProgramCurriculumCourse, $this>
     */
    public function curriculumCourses(): HasMany
    {
        return $this->hasMany(StudyProgramCurriculumCourse::class, 'study_program_curriculum_id');
    }

    /**
     * Get active curriculum courses displayed on the Aktif tab.
     *
     * @return HasMany<StudyProgramCurriculumCourse, $this>
     */
    public function activeCourses(): HasMany
    {
        return $this->curriculumCourses()->where('is_active', true);
    }

    /**
     * Get deactivated curriculum courses displayed on the Nonaktif tab.
     *
     * @return HasMany<StudyProgramCurriculumCourse, $this>
     */
    public function inactiveCourses(): HasMany
    {
        return $this->curriculumCourses()->where('is_active', false);
    }

    /**
     * Get configured curriculum grade scales ordered by display sequence.
     *
     * @return HasMany<CurriculumGradeScale, $this>
     */
    public function gradeScales(): HasMany
    {
        return $this->hasMany(CurriculumGradeScale::class, 'study_program_curriculum_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get course equivalency mappings (Ekivalensi Mata Kuliah) ordered by display sequence.
     *
     * @return HasMany<CurriculumCourseEquivalency, $this>
     */
    public function courseEquivalencies(): HasMany
    {
        return $this->hasMany(CurriculumCourseEquivalency::class, 'study_program_curriculum_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get graduation predicate rules (Predikat Kelulusan) ordered by order_number ascending.
     *
     * @return HasMany<CurriculumGraduationPredicate, $this>
     */
    public function graduationPredicates(): HasMany
    {
        return $this->hasMany(CurriculumGraduationPredicate::class, 'study_program_curriculum_id')
            ->orderBy('order_number')
            ->orderBy('id');
    }

    /**
     * Format a human-readable record title combining study program and curriculum year.
     */
    public function getDisplayTitleAttribute(): string
    {
        $programLabel = $this->studyProgram?->formatted_name ?: '-';

        return sprintf('%s (%s)', $programLabel, $this->curriculum_year);
    }
}
