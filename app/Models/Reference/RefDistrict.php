<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical master reference model for Districts (Kecamatan) shared across all panels.
 */
class RefDistrict extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_districts';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_city_id',
        'code',
        'name',
    ];

    /**
     * Configure activity logging options for district references.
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
     * Get the city or regency that owns this district.
     *
     * @return BelongsTo<RefCity, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(RefCity::class, 'ref_city_id');
    }
}
