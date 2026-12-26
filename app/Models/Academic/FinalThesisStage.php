<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master stage definition backing SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Tahap Tugas Akhir (ms-reftahapskripsi).
 */
class FinalThesisStage extends Model
{
    use LogsActivity;

    protected $table = 'final_thesis_stages';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
     * @return HasMany<FinalThesisStageRuleItem, $this>
     */
    public function ruleItems(): HasMany
    {
        return $this->hasMany(FinalThesisStageRuleItem::class, 'final_thesis_stage_id');
    }
}
