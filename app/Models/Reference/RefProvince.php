<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical master reference model for Provinces (Provinsi) shared across all panels.
 */
class RefProvince extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_provinces';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_country_id',
        'code',
        'name',
    ];

    /**
     * Auto-assign default domestic country (IDN) when omitted on create.
     */
    protected static function booted(): void
    {
        static::creating(static function (self $province): void {
            if ($province->ref_country_id === null) {
                $defaultCountryId = RefCountry::query()
                    ->where('code', 'IDN')
                    ->value('id');

                if ($defaultCountryId !== null) {
                    $province->ref_country_id = (int) $defaultCountryId;
                }
            }
        });
    }

    /**
     * Configure activity logging options for province references.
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
     * Get the country that owns this province.
     *
     * @return BelongsTo<RefCountry, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(RefCountry::class, 'ref_country_id');
    }

    /**
     * Get all cities and regencies under this province.
     *
     * @return HasMany<RefCity, $this>
     */
    public function cities(): HasMany
    {
        return $this->hasMany(RefCity::class, 'ref_province_id');
    }
}
