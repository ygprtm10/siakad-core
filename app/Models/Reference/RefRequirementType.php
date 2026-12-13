<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * System-seeded master reference model for SPMB requirement types (Jenis Syarat).
 */
class RefRequirementType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_requirement_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'requirement_groups',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requirement_groups' => 'array',
        ];
    }

    /**
     * Configure activity logging options for requirement type references.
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
     * Get selection requirements directly assigned to this requirement type.
     *
     * @return HasMany<RefSelectionRequirement, $this>
     */
    public function selectionRequirements(): HasMany
    {
        return $this->hasMany(RefSelectionRequirement::class, 'ref_requirement_type_id');
    }

    /**
     * Get selection requirements mapped to this requirement stage via pivot table.
     *
     * @return BelongsToMany<RefSelectionRequirement, $this>
     */
    public function mappedSelectionRequirements(): BelongsToMany
    {
        return $this->belongsToMany(
            RefSelectionRequirement::class,
            'ref_requirement_type_mappings',
            'ref_requirement_type_id',
            'ref_selection_requirement_id',
        )
            ->withPivot('is_required')
            ->withTimestamps();
    }

    /**
     * Get pivot mapping records linking requirements to this stage.
     *
     * @return HasMany<RefRequirementTypeMapping, $this>
     */
    public function requirementMappings(): HasMany
    {
        return $this->hasMany(RefRequirementTypeMapping::class, 'ref_requirement_type_id');
    }
}
