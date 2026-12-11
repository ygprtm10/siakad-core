<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot model mapping a course to a curriculum with its recommended semester and mandatory flag.
 */
class CurriculumCourse extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'academic_curriculum_courses';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'curriculum_id',
        'course_id',
        'semester_number',
        'is_mandatory',
        'feeder_id',
        'feeder_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'semester_number' => 'integer',
            'is_mandatory' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Get the owning curriculum.
     *
     * @return BelongsTo<Curriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id')->withoutUnitScope();
    }

    /**
     * Get the mapped course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }
}
