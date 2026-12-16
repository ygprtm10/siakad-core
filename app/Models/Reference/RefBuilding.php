<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for campus buildings (Gedung Kampus / list-gedung).
 */
class RefBuilding extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_buildings';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'floors_count' => 1,
        'rooms_count' => 0,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_campus_location_id',
        'code',
        'name',
        'address',
        'phone',
        'floors_count',
        'rooms_count',
        'latitude',
        'longitude',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'floors_count' => 'integer',
            'rooms_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for campus buildings.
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
     * Get the campus location that owns this building.
     *
     * @return BelongsTo<RefCampusLocation, $this>
     */
    public function campusLocation(): BelongsTo
    {
        return $this->belongsTo(RefCampusLocation::class, 'ref_campus_location_id');
    }
}
