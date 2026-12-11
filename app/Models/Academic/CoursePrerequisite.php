<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Defines a prerequisite course requirement and minimum grade point needed to enroll in a target course.
 */
class CoursePrerequisite extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'academic_course_prerequisites';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'prerequisite_course_id',
        'min_grade_point',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_grade_point' => 'decimal:2',
        ];
    }

    /**
     * Get the target course that requires the prerequisite.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the prerequisite course that must be completed first.
     *
     * @return BelongsTo<Course, $this>
     */
    public function prerequisiteCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'prerequisite_course_id')->withoutUnitScope();
    }
}
