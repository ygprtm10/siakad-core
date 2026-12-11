<?php

namespace App\Models\Academic;

use App\Enums\CourseType;
use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_id',
        'code',
        'name',
        'theory_credits',
        'practice_credits',
        'total_credits',
        'course_type',
        'is_active',
        'feeder_id',
        'feeder_synced_at',
    ];

    /**
     * Automatically keep total_credits synchronized with theory + practice credits when not explicitly set.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $course): void {
            $computed = (int) $course->theory_credits + (int) $course->practice_credits;

            if ($computed > 0) {
                $course->total_credits = $computed;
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
            'course_type' => CourseType::class,
            'is_active' => 'boolean',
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
