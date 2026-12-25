<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-stage requirement row backing the "Tambah Syarat - {Nama Tahapan}" modal
 * inside Detail Tahap on ThesisProposalStageRuleResource.
 */
class ThesisProposalStageRuleRequirement extends Model
{
    use LogsActivity;

    public const TYPE_UPLOAD_FILE = 'upload_file';

    public const TYPE_LINK = 'link';

    public const TYPE_NO_UPLOAD = 'no_upload';

    protected $table = 'thesis_proposal_stage_rule_requirements';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'requirement_type' => self::TYPE_UPLOAD_FILE,
        'is_active' => true,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_stage_rule_item_id',
        'name',
        'description',
        'requirement_type',
        'physical_quantity',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thesis_proposal_stage_rule_item_id' => 'integer',
            'physical_quantity' => 'integer',
            'is_active' => 'boolean',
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
     * @return BelongsTo<ThesisProposalStageRuleItem, $this>
     */
    public function ruleItem(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalStageRuleItem::class, 'thesis_proposal_stage_rule_item_id');
    }
}
