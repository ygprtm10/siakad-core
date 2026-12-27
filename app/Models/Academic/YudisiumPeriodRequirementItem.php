<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Individual requirement item inside a YudisiumPeriodRequirement configuration.
 */
class YudisiumPeriodRequirementItem extends Model
{
    protected $table = 'yudisium_period_requirement_items';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'requires_upload' => true,
        'is_required' => true,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'yudisium_period_requirement_id',
        'yudisium_requirement_id',
        'requires_upload',
        'is_required',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'yudisium_period_requirement_id' => 'integer',
            'yudisium_requirement_id' => 'integer',
            'requires_upload' => 'boolean',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<YudisiumPeriodRequirement, $this>
     */
    public function periodRequirement(): BelongsTo
    {
        return $this->belongsTo(YudisiumPeriodRequirement::class, 'yudisium_period_requirement_id');
    }

    /**
     * @return BelongsTo<YudisiumRequirement, $this>
     */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(YudisiumRequirement::class, 'yudisium_requirement_id');
    }
}
