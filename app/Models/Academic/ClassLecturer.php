<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teaching assignment linking a lecturer to a course class with SKS credit allocation and meeting counts.
 */
class ClassLecturer extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'academic_class_lecturers';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_class_id',
        'lecturer_id',
        'is_primary',
        'credit_allocation',
        'planned_meetings',
        'actual_meetings',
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
            'is_primary' => 'boolean',
            'credit_allocation' => 'decimal:2',
            'planned_meetings' => 'integer',
            'actual_meetings' => 'integer',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Get the assigned course class.
     *
     * @return BelongsTo<CourseClass, $this>
     */
    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class, 'course_class_id')->withoutUnitScope();
    }

    /**
     * Get the assigned lecturer.
     *
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'lecturer_id')->withoutUnitScope();
    }
}
