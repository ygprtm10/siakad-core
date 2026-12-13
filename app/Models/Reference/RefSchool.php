<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for origin schools (Sekolah) linked to Neo Feeder regions via id_wilayah.
 */
class RefSchool extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_schools';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'npsn',
        'province_id',
        'regency_id',
        'school_type',
        'name',
        'address',
        'rt',
        'rw',
        'postal_code',
        'phone',
        'email',
        'website',
        'accreditation',
    ];

    /**
     * Configure activity logging options for school references.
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
     * Get the province region matched by Neo Feeder region code (id_wilayah).
     *
     * @return BelongsTo<Region, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'province_id', 'feeder_region_id');
    }

    /**
     * Get the regency/city region matched by Neo Feeder region code (id_wilayah).
     *
     * @return BelongsTo<Region, $this>
     */
    public function regency(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regency_id', 'feeder_region_id');
    }
}
