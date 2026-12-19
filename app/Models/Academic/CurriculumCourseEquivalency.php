<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Course equivalency mapping entry (Ekivalensi Mata Kuliah) linking a target course
 * in a StudyProgramCurriculum to one or more equivalent source courses from a prior
 * or alternate curriculum year.
 */
class CurriculumCourseEquivalency extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_course_equivalencies';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_curriculum_id',
        'source_curriculum_year',
        'target_course_id',
        'source_course_id',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Keep source_curriculum_year trimmed cleanly before persistence.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $equivalency): void {
            $equivalency->source_curriculum_year = trim((string) $equivalency->source_curriculum_year);
        });
    }

    /**
     * Configure activity logging options for course equivalency mappings.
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
     * Get the owning target study program curriculum header.
     *
     * @return BelongsTo<StudyProgramCurriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(StudyProgramCurriculum::class, 'study_program_curriculum_id')
            ->withoutUnitScope();
    }

    /**
     * Get the target course belonging to the current curriculum.
     *
     * @return BelongsTo<Course, $this>
     */
    public function targetCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'target_course_id')
            ->withoutUnitScope();
    }

    /**
     * Get the equivalent source course from the source curriculum year.
     *
     * @return BelongsTo<Course, $this>
     */
    public function sourceCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'source_course_id')
            ->withoutUnitScope();
    }
}
