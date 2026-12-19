<?php

namespace App\Models\Academic;

use App\Models\Reference\RefGradeComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Evaluation component or nested sub-method (Komponen Evaluasi / Sub Metode Evaluasi)
 * linked to an academic course and reference grade element (ref_grade_components).
 */
class CourseEvaluationComponent extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'course_evaluation_components';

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
        'course_id',
        'parent_id',
        'grade_element_id',
        'custom_name',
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
     * Get the owning course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the parent evaluation component when this row is a sub-method.
     *
     * @return BelongsTo<CourseEvaluationComponent, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Get nested sub-method evaluation components ordered by sort_order ascending.
     *
     * @return HasMany<CourseEvaluationComponent, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get the master reference grade element (Unsur Nilai).
     *
     * @return BelongsTo<RefGradeComponent, $this>
     */
    public function gradeElement(): BelongsTo
    {
        return $this->belongsTo(RefGradeComponent::class, 'grade_element_id');
    }

    /**
     * Return the display label prioritizing master grade element name then custom fallback.
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->gradeElement instanceof RefGradeComponent && filled($this->gradeElement->name)) {
            return (string) $this->gradeElement->name;
        }

        return filled($this->custom_name) ? (string) $this->custom_name : '-';
    }
}
