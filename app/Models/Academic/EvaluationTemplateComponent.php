<?php

namespace App\Models\Academic;

use App\Models\Reference\RefGradeComponent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Evaluation component or nested sub-method row belonging to an EvaluationTemplate.
 * Top-level component weights sum to 100% of the course; sub-method weights under
 * a parent component sum to 100% of that parent's share.
 */
class EvaluationTemplateComponent extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'evaluation_template_components';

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
        'evaluation_template_id',
        'parent_id',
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
     * Get the owning evaluation template header.
     *
     * @return BelongsTo<EvaluationTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(EvaluationTemplate::class, 'evaluation_template_id')->withoutUnitScope();
    }

    /**
     * Get the parent evaluation component when this row is a sub-method.
     *
     * @return BelongsTo<EvaluationTemplateComponent, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Get nested sub-method evaluation components ordered by sort_order asc.
     *
     * @return HasMany<EvaluationTemplateComponent, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get the master reference grade element (Unsur Nilai / ref_grade_components).
     *
     * @return BelongsTo<RefGradeComponent, $this>
     */
    public function gradeElement(): BelongsTo
    {
        return $this->belongsTo(RefGradeComponent::class, 'grade_element_id');
    }

    /**
     * Resolve the human-readable grade element name.
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->gradeElement instanceof RefGradeComponent && filled($this->gradeElement->name)) {
            return (string) $this->gradeElement->name;
        }

        return '-';
    }
}
