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
        'theory_credits',
        'practice_credits',
        'total_credits',
        'credits',
        'course_type',
        'course_type_id',
        'course_group_id',
        'coordinator_id',
        'is_active',
        'has_cpl',
        'has_cpmk',
        'feeder_id',
        'feeder_synced_at',
    ];

    /**
     * Keep curriculum_year trimmed and synchronize decimal credits with legacy total_credits.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $course): void {
            $year = trim((string) ($course->curriculum_year ?? ''));
            $course->curriculum_year = $year !== '' ? $year : '2026';

            if ($course->isDirty(['theory_credits', 'practice_credits'])) {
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
            'course_type' => CourseType::class,
            'is_active' => 'boolean',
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
        $numeric = (float) ($this->credits ?? $this->total_credits ?? 0);

        if ((float) (int) $numeric === $numeric) {
            return (string) (int) $numeric;
        }

        return rtrim(rtrim(number_format($numeric, 2, '.', ''), '0'), '.');
    }

    /**
     * Determine whether an RPS record exists, honoring eager-loaded withExists('rps') counts.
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
     * Get curriculum mappings referencing this course.
     *
     * @return HasMany<CurriculumCourse, $this>
     */
    public function curriculumCourses(): HasMany
    {
        return $this->hasMany(CurriculumCourse::class, 'course_id');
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
