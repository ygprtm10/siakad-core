<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-component numeric score belonging to a LectureClassEnrollment and
 * a LectureClassEvaluationComponent.
 */
class LectureClassStudentScore extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_student_scores';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_whitened' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_enrollment_id',
        'lecture_class_evaluation_component_id',
        'score',
        'is_whitened',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_enrollment_id' => 'integer',
            'lecture_class_evaluation_component_id' => 'integer',
            'score' => 'decimal:2',
            'is_whitened' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options.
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
     * Get the owning class student enrollment.
     *
     * @return BelongsTo<LectureClassEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(LectureClassEnrollment::class, 'lecture_class_enrollment_id');
    }

    /**
     * Get the associated class evaluation component.
     *
     * @return BelongsTo<LectureClassEvaluationComponent, $this>
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(LectureClassEvaluationComponent::class, 'lecture_class_evaluation_component_id');
    }
}
