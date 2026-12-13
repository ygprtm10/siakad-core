<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot model mapping SPMB selection requirements to requirement stages (Jenis Syarat).
 */
class RefRequirementTypeMapping extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'ref_requirement_type_mappings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_selection_requirement_id',
        'ref_requirement_type_id',
        'is_required',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
        ];
    }

    /**
     * Get the selection requirement linked by this mapping.
     *
     * @return BelongsTo<RefSelectionRequirement, $this>
     */
    public function selectionRequirement(): BelongsTo
    {
        return $this->belongsTo(RefSelectionRequirement::class, 'ref_selection_requirement_id');
    }

    /**
     * Get the requirement type (stage) linked by this mapping.
     *
     * @return BelongsTo<RefRequirementType, $this>
     */
    public function requirementType(): BelongsTo
    {
        return $this->belongsTo(RefRequirementType::class, 'ref_requirement_type_id');
    }
}
