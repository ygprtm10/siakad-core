<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-academic-period & hierarchical unit requirement setting header backing
 * SIM Akademik Perkuliahan > Data Yudisium > Syarat Yudisium Per Prodi.
 */
class YudisiumPeriodRequirement extends Model
{
    use LogsActivity;

    protected $table = 'yudisium_period_requirements';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'unit_key',
        'unit_label',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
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
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return HasMany<YudisiumPeriodRequirementItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(YudisiumPeriodRequirementItem::class, 'yudisium_period_requirement_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
