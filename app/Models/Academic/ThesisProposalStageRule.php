<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-unit stage and exam requirement configuration summary backing SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Aturan Tahap dan Syarat Ujian Proposal (ms-syaratajuta).
 */
class ThesisProposalStageRule extends Model
{
    use LogsActivity;

    protected $table = 'thesis_proposal_stage_rules';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
        'stage_count' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'unit_key',
        'unit_label',
        'thesis_type',
        'stage_count',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage_count' => 'integer',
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
     * @return HasMany<ThesisProposalStageRuleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ThesisProposalStageRuleItem::class, 'thesis_proposal_stage_rule_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
