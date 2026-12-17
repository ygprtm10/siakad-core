<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical master reference model for Cities/Regencies (Kota/Kabupaten) shared across all panels.
 */
class RefCity extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_cities';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_province_id',
        'code',
        'name',
    ];

    /**
     * Configure activity logging options for city references.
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
     * Get the province that owns this city or regency.
     *
     * @return BelongsTo<RefProvince, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(RefProvince::class, 'ref_province_id');
    }

    /**
     * Get all districts under this city or regency.
     *
     * @return HasMany<RefDistrict, $this>
     */
    public function districts(): HasMany
    {
        return $this->hasMany(RefDistrict::class, 'ref_city_id');
    }
}
