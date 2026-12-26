<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Ordered stage assignment row inside a FinalThesisStageRule
 * (Detail Tahap inside ms-syaratskripsi).
 */
class FinalThesisStageRuleItem extends Model
{
    use LogsActivity;

    public const STAGE_TYPE_WITHOUT_EXAM = 'without_exam';

    public const STAGE_TYPE_WITH_EXAM = 'with_exam';

    protected $table = 'final_thesis_stage_rule_items';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
        'stage_type' => self::STAGE_TYPE_WITHOUT_EXAM,
        'composition_configured' => false,
        'use_supervisor_role' => false,
        'use_examiner_role' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_stage_rule_id',
        'final_thesis_stage_id',
        'sort_order',
        'stage_type',
        'weight',
        'composition_configured',
        'use_supervisor_role',
        'supervisor_role_weight',
        'supervisor_portions',
        'supervisor_components',
        'use_examiner_role',
        'examiner_role_weight',
        'examiner_portions',
        'examiner_components',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_stage_rule_id' => 'integer',
            'final_thesis_stage_id' => 'integer',
            'sort_order' => 'integer',
            'weight' => 'decimal:2',
            'composition_configured' => 'boolean',
            'use_supervisor_role' => 'boolean',
            'supervisor_role_weight' => 'decimal:2',
            'supervisor_portions' => 'array',
            'supervisor_components' => 'array',
            'use_examiner_role' => 'boolean',
            'examiner_role_weight' => 'decimal:2',
            'examiner_portions' => 'array',
            'examiner_components' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<FinalThesisStageRule, $this>
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(FinalThesisStageRule::class, 'final_thesis_stage_rule_id');
    }

    /**
     * @return BelongsTo<FinalThesisStage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(FinalThesisStage::class, 'final_thesis_stage_id');
    }

    /**
     * @return HasMany<FinalThesisStageRuleRequirement, $this>
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(FinalThesisStageRuleRequirement::class, 'final_thesis_stage_rule_item_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
