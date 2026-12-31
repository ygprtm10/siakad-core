<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-course class projection row stored under a ClassProjectionSnapshot, powering the
 * 16-column native Filament 5 Table on /academic/proyeksikelas and printable reports.
 */
class ClassProjectionItem extends Model
{
    public const STATUS_SUFFICIENT = 'sufficient';

    public const STATUS_SHORTAGE = 'shortage';

    /**
     * The table associated with the model.
     */
    protected $table = 'class_projection_items';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_mandatory' => true,
        'semester' => 1,
        'study_program_count' => 1,
        'student_count' => 0,
        'krs_taken_count' => 0,
        'retake_count' => 0,
        'class_capacity' => 0,
        'class_count' => 0,
        'seat_shortage' => 0,
        'class_shortage' => 0,
        'status' => self::STATUS_SUFFICIENT,
        'krs_ready_count' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'class_projection_snapshot_id',
        'course_id',
        'course_code',
        'course_name',
        'is_mandatory',
        'semester',
        'study_program_ids',
        'study_program_count',
        'student_count',
        'student_breakdown_label',
        'krs_taken_count',
        'krs_taken_breakdown_label',
        'retake_count',
        'class_capacity',
        'class_count',
        'avg_capacity',
        'ideal_class_count',
        'seat_shortage',
        'class_shortage',
        'status',
        'krs_ready_count',
        'krs_issues',
        'class_names',
        'quota_by_prodi',
        'study_systems',
        'cohort_years',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'class_projection_snapshot_id' => 'integer',
            'course_id' => 'integer',
            'is_mandatory' => 'boolean',
            'semester' => 'integer',
            'study_program_ids' => 'array',
            'study_program_count' => 'integer',
            'student_count' => 'integer',
            'krs_taken_count' => 'integer',
            'retake_count' => 'integer',
            'class_capacity' => 'integer',
            'class_count' => 'integer',
            'avg_capacity' => 'integer',
            'ideal_class_count' => 'integer',
            'seat_shortage' => 'integer',
            'class_shortage' => 'integer',
            'krs_ready_count' => 'integer',
            'krs_issues' => 'array',
            'quota_by_prodi' => 'array',
            'study_systems' => 'array',
            'cohort_years' => 'array',
        ];
    }

    /**
     * Get the parent class projection snapshot.
     *
     * @return BelongsTo<ClassProjectionSnapshot, $this>
     */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ClassProjectionSnapshot::class, 'class_projection_snapshot_id');
    }

    /**
     * Get the referenced academic course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }
}
