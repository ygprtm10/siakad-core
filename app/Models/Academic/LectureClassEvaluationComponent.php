<?php

namespace App\Models\Academic;

use App\Models\Reference\RefGradeComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Class-level grade composition component belonging to a LectureClass.
 * Populated via Reset Komposisi Nilai from the course's evaluation components
 * or matching EvaluationTemplate, and ready for future Nilai Perkuliahan grading.
 */
class LectureClassEvaluationComponent extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_evaluation_components';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'weight' => 0.00,
        'is_passing_requirement' => false,
        'sort_order' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'grade_element_id',
        'evaluation_type_code',
        'weight',
        'is_passing_requirement',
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
            'lecture_class_id' => 'integer',
            'grade_element_id' => 'integer',
            'weight' => 'decimal:2',
            'is_passing_requirement' => 'boolean',
            'sort_order' => 'integer',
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
     * Get the owning lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the referenced grade element (Unsur Nilai / ref_grade_components).
     *
     * @return BelongsTo<RefGradeComponent, $this>
     */
    public function gradeElement(): BelongsTo
    {
        return $this->belongsTo(RefGradeComponent::class, 'grade_element_id');
    }
}
