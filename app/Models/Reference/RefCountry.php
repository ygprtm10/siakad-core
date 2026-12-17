<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for Countries (Negara) keyed by ISO 3166-1 alpha-3 code.
 */
class RefCountry extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_countries';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'emis_code',
    ];

    /**
     * Configure activity logging options for country references.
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
     * Get all provinces belonging to this country.
     *
     * @return HasMany<RefProvince, $this>
     */
    public function provinces(): HasMany
    {
        return $this->hasMany(RefProvince::class, 'ref_country_id');
    }

    /**
     * Get all administrative regions belonging to this country.
     *
     * @return HasMany<Region, $this>
     */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class, 'country_code', 'code');
    }
}
