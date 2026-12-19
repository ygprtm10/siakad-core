<?php

namespace App\Models\Academic;

use App\Enums\CourseType;
use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\RefCourseGroup;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Academic course master record belonging to a study program, with prerequisite support.
 */
class Course extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_courses';

    /**
     * Default attribute values for curriculum-year courses and OBE fill status flags.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'curriculum_year' => '2026',
        'credits' => 0.00,
        'sks_face_to_face' => 0.00,
        'sks_practicum' => 0.00,
        'sks_field_practice' => 0.00,
        'sks_simulation' => 0.00,
        'is_mku' => false,
        'has_sap' => false,
        'has_syllabus' => false,
        'has_teaching_material' => false,
        'has_textbook' => false,
        'is_locked_in_curriculum' => false,
        'has_cpl' => false,
        'has_cpmk' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_id',
        'curriculum_year',
        'code',
        'name',
        'name_en',
        'theory_credits',
        'practice_credits',
        'total_credits',
        'credits',
        'sks_face_to_face',
        'sks_practicum',
        'sks_field_practice',
        'sks_simulation',
        'course_type',
        'course_type_id',
        'course_group_id',
        'course_cluster',
        'coordinator_id',
        'is_active',
        'is_mku',
        'has_sap',
        'has_syllabus',
        'has_teaching_material',
        'has_textbook',
        'default_semester',
        'is_locked_in_curriculum',
        'has_cpl',
        'has_cpmk',
        'feeder_id',
        'feeder_synced_at',
    ];

    /**
     * Keep curriculum_year trimmed and synchronize SKS components, credits, and legacy total_credits.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $course): void {
            $year = trim((string) ($course->curriculum_year ?? ''));
            $course->curriculum_year = $year !== '' ? $year : '2026';

            $componentFields = [
                'sks_face_to_face',
                'sks_practicum',
                'sks_field_practice',
                'sks_simulation',
            ];

            $componentSum = round(
                (float) ($course->sks_face_to_face ?? 0)
                + (float) ($course->sks_practicum ?? 0)
                + (float) ($course->sks_field_practice ?? 0)
                + (float) ($course->sks_simulation ?? 0),
                2,
            );

            if ($course->isDirty($componentFields)) {
                $course->credits = $componentSum;
                $course->theory_credits = (int) round((float) ($course->sks_face_to_face ?? 0));
                $course->practice_credits = (int) round(
                    (float) ($course->sks_practicum ?? 0)
                    + (float) ($course->sks_field_practice ?? 0)
                    + (float) ($course->sks_simulation ?? 0),
                );
                $course->total_credits = (int) round($componentSum);
            } elseif ($course->isDirty(['theory_credits', 'practice_credits'])) {
                $computed = (int) $course->theory_credits + (int) $course->practice_credits;

                if ($computed > 0) {
                    $course->total_credits = $computed;

                    if (! $course->isDirty('credits')) {
                        $course->credits = $computed;
                    }
                }
            } elseif ($course->isDirty('credits') && (float) $course->credits > 0 && ! $course->isDirty('total_credits')) {
                $course->total_credits = (int) round((float) $course->credits);
            } elseif ((float) $course->credits <= 0 && (int) $course->total_credits > 0) {
                $course->credits = (int) $course->total_credits;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'theory_credits' => 'integer',
            'practice_credits' => 'integer',
            'total_credits' => 'integer',
            'credits' => 'decimal:2',
            'sks_face_to_face' => 'decimal:2',
            'sks_practicum' => 'decimal:2',
            'sks_field_practice' => 'decimal:2',
            'sks_simulation' => 'decimal:2',
            'course_type' => CourseType::class,
            'is_active' => 'boolean',
            'is_mku' => 'boolean',
            'has_sap' => 'boolean',
            'has_syllabus' => 'boolean',
            'has_teaching_material' => 'boolean',
            'has_textbook' => 'boolean',
            'default_semester' => 'integer',
            'is_locked_in_curriculum' => 'boolean',
            'has_cpl' => 'boolean',
            'has_cpmk' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for courses.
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
     * Get the master reference course type (Jenis Mata Kuliah).
     *
     * @return BelongsTo<RefCourseType, $this>
     */
    public function courseType(): BelongsTo
    {
        return $this->belongsTo(RefCourseType::class, 'course_type_id');
    }

    /**
     * Get the master reference course group (Kelompok Mata Kuliah).
     *
     * @return BelongsTo<RefCourseGroup, $this>
     */
    public function courseGroup(): BelongsTo
    {
        return $this->belongsTo(RefCourseGroup::class, 'course_group_id');
    }

    /**
     * Get the course coordinator employee (Koordinator Mata Kuliah).
     *
     * @return BelongsTo<Employee, $this>
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'coordinator_id')->withoutUnitScope();
    }

    /**
     * Get the Semester Learning Plan (RPS) record for this course.
     *
     * @return HasOne<CourseRps, $this>
     */
    public function rps(): HasOne
    {
        return $this->hasOne(CourseRps::class, 'course_id');
    }

    /**
     * Get assigned RPS developer records ordered by sort_order.
     *
     * @return HasMany<CourseRpsDeveloper, $this>
     */
    public function rpsDevelopers(): HasMany
    {
        return $this->hasMany(CourseRpsDeveloper::class, 'course_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get assigned teaching lecturer records ordered by sort_order.
     *
     * @return HasMany<CourseLecturer, $this>
     */
    public function courseLecturers(): HasMany
    {
        return $this->hasMany(CourseLecturer::class, 'course_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get CPL mapping pivot rows for this course.
     *
     * @return HasMany<CourseCplMapping, $this>
     */
    public function cplMappings(): HasMany
    {
        return $this->hasMany(CourseCplMapping::class, 'course_id');
    }

    /**
     * Get mapped StudyProgramCpl outcomes for this course ordered by sort_order and code.
     *
     * @return BelongsToMany<StudyProgramCpl, $this>
     */
    public function cpls(): BelongsToMany
    {
        return $this->belongsToMany(
            StudyProgramCpl::class,
            'course_cpl_mappings',
            'course_id',
            'study_program_cpl_id',
        )
            ->orderBy('study_program_cpls.sort_order')
            ->orderBy('study_program_cpls.code')
            ->withTimestamps();
    }

    /**
     * Get Course Learning Outcomes (CPMK) ordered by sort_order and code.
     *
     * @return HasMany<CourseCpmk, $this>
     */
    public function cpmks(): HasMany
    {
        return $this->hasMany(CourseCpmk::class, 'course_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get per-session learning plans (Rencana Pembelajaran) ordered by session_number ascending.
     *
     * @return HasMany<CourseLearningPlan, $this>
     */
    public function learningPlans(): HasMany
    {
        return $this->hasMany(CourseLearningPlan::class, 'course_id')
            ->orderBy('session_number')
            ->orderBy('id');
    }

    /**
     * Get top-level evaluation components (Komponen Evaluasi) ordered by sort_order ascending.
     *
     * @return HasMany<CourseEvaluationComponent, $this>
     */
    public function evaluationComponents(): HasMany
    {
        return $this->hasMany(CourseEvaluationComponent::class, 'course_id')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get all evaluation components (top-level and nested sub-methods) for this course.
     *
     * @return HasMany<CourseEvaluationComponent, $this>
     */
    public function allEvaluationComponents(): HasMany
    {
        return $this->hasMany(CourseEvaluationComponent::class, 'course_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get PDDIKTI Neo Feeder evaluation reporting rows (Pelaporan Metode Evaluasi).
     *
     * @return HasMany<CourseEvaluationReport, $this>
     */
    public function evaluationReports(): HasMany
    {
        return $this->hasMany(CourseEvaluationReport::class, 'course_id');
    }

    /**
     * Format decimal credit values cleanly without trailing ".00" when whole numbers.
     */
    public static function formatDecimalNumber(float|int|string|null $value): string
    {
        $numeric = (float) ($value ?? 0);

        if ((float) (int) $numeric === $numeric) {
            return (string) (int) $numeric;
        }

        return rtrim(rtrim(number_format($numeric, 2, '.', ''), '0'), '.');
    }

    /**
     * Return the 4-digit curriculum year label (e.g., "2026").
     */
    public function getCurriculumYearLabelAttribute(): string
    {
        $raw = trim((string) ($this->curriculum_year ?? ''));

        if (preg_match('/\d{4}/', $raw, $matches) === 1) {
            return $matches[0];
        }

        return $raw !== '' ? $raw : '2026';
    }

    /**
     * Format decimal credits cleanly without trailing ".00" when whole numbers.
     */
    public function getFormattedCreditsAttribute(): string
    {
        return self::formatDecimalNumber($this->credits ?? $this->total_credits ?? 0);
    }

    /**
     * Determine whether an RPS record exists, honoring eager-loaded withExists('rps').
     */
    public function getHasRpsAttribute(): bool
    {
        if (array_key_exists('rps_exists', $this->attributes)) {
            return (bool) $this->attributes['rps_exists'];
        }

        if ($this->relationLoaded('rps')) {
            return $this->getRelation('rps') !== null;
        }

        return $this->rps()->exists();
    }

    /**
     * Determine whether any CPL mapping exists (falling back to legacy has_cpl boolean flag).
     */
    public function getHasMappedCplAttribute(): bool
    {
        if (array_key_exists('cpl_mappings_exists', $this->attributes)) {
            return (bool) $this->attributes['cpl_mappings_exists'] || (bool) $this->has_cpl;
        }

        if ($this->relationLoaded('cplMappings')) {
            return $this->cplMappings->isNotEmpty() || (bool) $this->has_cpl;
        }

        return (bool) $this->has_cpl || $this->cplMappings()->exists();
    }

    /**
     * Determine whether any CPMK record exists (falling back to legacy has_cpmk boolean flag).
     */
    public function getHasMappedCpmkAttribute(): bool
    {
        if (array_key_exists('cpmks_exists', $this->attributes)) {
            return (bool) $this->attributes['cpmks_exists'] || (bool) $this->has_cpmk;
        }

        if ($this->relationLoaded('cpmks')) {
            return $this->cpmks->isNotEmpty() || (bool) $this->has_cpmk;
        }

        return (bool) $this->has_cpmk || $this->cpmks()->exists();
    }

    /**
     * Get prerequisite mapping records for this course.
     *
     * @return HasMany<CoursePrerequisite, $this>
     */
    public function prerequisiteRules(): HasMany
    {
        return $this->hasMany(CoursePrerequisite::class, 'course_id');
    }

    /**
     * Get prerequisite courses required before taking this course.
     *
     * @return BelongsToMany<Course, $this>
     */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'academic_course_prerequisites',
            'course_id',
            'prerequisite_course_id',
        )
            ->withoutUnitScope()
            ->withPivot(['min_grade_point'])
            ->withTimestamps();
    }

    /**
     * Get legacy curriculum mappings referencing this course.
     *
     * @return HasMany<CurriculumCourse, $this>
     */
    public function curriculumCourses(): HasMany
    {
        return $this->hasMany(CurriculumCourse::class, 'course_id');
    }

    /**
     * Get Study Program Curriculum mappings (Kurikulum Prodi) referencing this course.
     *
     * @return HasMany<StudyProgramCurriculumCourse, $this>
     */
    public function curriculumMappings(): HasMany
    {
        return $this->hasMany(StudyProgramCurriculumCourse::class, 'course_id');
    }

    /**
     * Get offered course classes for this course.
     *
     * @return HasMany<CourseClass, $this>
     */
    public function courseClasses(): HasMany
    {
        return $this->hasMany(CourseClass::class, 'course_id')->withoutUnitScope();
    }
}
