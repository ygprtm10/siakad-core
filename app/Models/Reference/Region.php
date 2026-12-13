<?php

namespace App\Models\Reference;

use App\Enums\RegionLevel;
use App\Services\Reference\RegionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Hierarchical region reference model aligned with Neo Feeder GetWilayah.
 */
class Region extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_regions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'feeder_region_id',
        'country_code',
        'parent_id',
        'name',
        'level',
        'latitude',
        'longitude',
        'is_dtpk',
        'feeder_synced_at',
    ];

    /**
     * Boot the model and invalidate region cache when records change.
     */
    protected static function booted(): void
    {
        static::saved(static function (self $region): void {
            app(RegionService::class)->clearCache($region->parent_id);
        });

        static::deleted(static function (self $region): void {
            app(RegionService::class)->clearCache($region->parent_id);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => RegionLevel::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_dtpk' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for regions.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the country associated with this administrative region.
     *
     * @return BelongsTo<RefCountry, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(RefCountry::class, 'country_code', 'code');
    }

    /**
     * Get the parent region in the administrative hierarchy.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Get child regions under this administrative region.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Scope query by region hierarchy level.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOfLevel(Builder $query, RegionLevel|string $level): Builder
    {
        $value = $level instanceof RegionLevel ? $level->value : $level;

        return $query->where('level', $value);
    }
}
