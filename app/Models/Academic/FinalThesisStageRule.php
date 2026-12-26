<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-unit, per-thesis-type, per-effective-period stage and exam requirement configuration
 * backing SIM Akademik Perkuliahan > Data Tugas Akhir > Aturan Tahap dan Syarat Ujian TA
 * (ms-syaratskripsi).
 */
class FinalThesisStageRule extends Model
{
    use LogsActivity;

    protected $table = 'final_thesis_stage_rules';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'thesis_type' => FinalThesis::TYPE_SKRIPSI,
        'stage_count' => 0,
        'total_weight' => 0.00,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'unit_key',
        'unit_label',
        'thesis_type',
        'effective_period_id',
        'stage_count',
        'total_weight',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_period_id' => 'integer',
            'stage_count' => 'integer',
            'total_weight' => 'decimal:2',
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
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function effectivePeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'effective_period_id');
    }

    /**
     * @return HasMany<FinalThesisStageRuleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(FinalThesisStageRuleItem::class, 'final_thesis_stage_rule_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
