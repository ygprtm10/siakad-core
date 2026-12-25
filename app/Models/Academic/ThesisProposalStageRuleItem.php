<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Ordered stage assignment row inside an Aturan Tahap dan Syarat Ujian Proposal rule
 * (Detail Tahap sub-navigation page on ThesisProposalStageRuleResource).
 */
class ThesisProposalStageRuleItem extends Model
{
    use LogsActivity;

    public const STAGE_TYPE_WITHOUT_EXAM = 'without_exam';

    public const STAGE_TYPE_WITH_EXAM = 'with_exam';

    protected $table = 'thesis_proposal_stage_rule_items';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
        'stage_type' => self::STAGE_TYPE_WITHOUT_EXAM,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_stage_rule_id',
        'thesis_proposal_stage_id',
        'sort_order',
        'stage_type',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thesis_proposal_stage_rule_id' => 'integer',
            'thesis_proposal_stage_id' => 'integer',
            'sort_order' => 'integer',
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
     * @return BelongsTo<ThesisProposalStageRule, $this>
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalStageRule::class, 'thesis_proposal_stage_rule_id');
    }

    /**
     * @return BelongsTo<ThesisProposalStage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalStage::class, 'thesis_proposal_stage_id');
    }

    /**
     * @return HasMany<ThesisProposalStageRuleRequirement, $this>
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(ThesisProposalStageRuleRequirement::class, 'thesis_proposal_stage_rule_item_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
