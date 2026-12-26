<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-stage requirement row backing the "Tambah Syarat - {Nama Tahapan}" modal
 * inside Detail Tahap on FinalThesisStageRuleResource.
 */
class FinalThesisStageRuleRequirement extends Model
{
    use LogsActivity;

    public const TYPE_NO_UPLOAD = 'no_upload';

    public const TYPE_SUPERVISION = 'supervision';

    public const TYPE_UPLOAD_FILE = 'upload_file';

    public const TYPE_LINK = 'link';

    protected $table = 'final_thesis_stage_rule_requirements';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'requirement_type' => self::TYPE_NO_UPLOAD,
        'is_active' => true,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_stage_rule_item_id',
        'name',
        'description',
        'requirement_type',
        'required_quantity',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_stage_rule_item_id' => 'integer',
            'required_quantity' => 'integer',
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
     * @return BelongsTo<FinalThesisStageRuleItem, $this>
     */
    public function ruleItem(): BelongsTo
    {
        return $this->belongsTo(FinalThesisStageRuleItem::class, 'final_thesis_stage_rule_item_id');
    }
}
