<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master document requirement definition for SIM Akademik Perkuliahan > Data Yudisium.
 */
class YudisiumRequirement extends Model
{
    use LogsActivity;

    protected $table = 'yudisium_requirements';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_required' => true,
        'is_active' => true,
        'is_system_default' => false,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'is_required',
        'is_active',
        'is_system_default',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'is_system_default' => 'boolean',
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
     * @return HasMany<YudisiumApplicationDocument, $this>
     */
    public function applicationDocuments(): HasMany
    {
        return $this->hasMany(YudisiumApplicationDocument::class, 'yudisium_requirement_id');
    }

    /**
     * @return HasMany<YudisiumPeriodRequirementItem, $this>
     */
    public function periodRequirementItems(): HasMany
    {
        return $this->hasMany(YudisiumPeriodRequirementItem::class, 'yudisium_requirement_id');
    }
}
