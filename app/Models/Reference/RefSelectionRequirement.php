<?php

namespace App\Models\Reference;

use App\Enums\SelectionRequirementInputType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB selection requirements (Syarat Seleksi).
 */
class RefSelectionRequirement extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_selection_requirements';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'requirement_input_type',
        'ref_requirement_type_id',
        'requirement_group',
        'points',
        'choice_options',
        'template_path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requirement_input_type' => SelectionRequirementInputType::class,
            'points' => 'decimal:2',
            'choice_options' => 'array',
        ];
    }

    /**
     * Configure activity logging options for selection requirement references.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the primary requirement type (Jenis Syarat) assigned to this requirement.
     *
     * @return BelongsTo<RefRequirementType, $this>
     */
    public function requirementType(): BelongsTo
    {
        return $this->belongsTo(RefRequirementType::class, 'ref_requirement_type_id');
    }

    /**
     * Get the multi-stage requirement type mappings via pivot table.
     *
     * @return BelongsToMany<RefRequirementType, $this>
     */
    public function requirementTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            RefRequirementType::class,
            'ref_requirement_type_mappings',
            'ref_selection_requirement_id',
            'ref_requirement_type_id',
        )
            ->withPivot('is_required')
            ->withTimestamps();
    }

    /**
     * Get the explicit pivot mapping records for this requirement.
     *
     * @return HasMany<RefRequirementTypeMapping, $this>
     */
    public function typeMappings(): HasMany
    {
        return $this->hasMany(RefRequirementTypeMapping::class, 'ref_selection_requirement_id');
    }
}
