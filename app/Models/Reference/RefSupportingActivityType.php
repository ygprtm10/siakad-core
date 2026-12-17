<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for supporting activity types
 * (Jenis Kegiatan Pendukung / ms-jeniskegiatan), kept distinct from RefAcademicActivity (ms-kegiatan).
 */
class RefSupportingActivityType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_supporting_activity_types';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_system' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'is_system',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /**
     * Determine whether this record is a protected system supporting activity type
     * (either flagged is_system or carrying the system-reserved prefix A).
     */
    public function isProtectedSystemRecord(): bool
    {
        return $this->is_system || Str::startsWith(strtoupper((string) $this->code), 'A');
    }

    /**
     * Prevent accidental deletion of protected system supporting activity types.
     */
    protected static function booted(): void
    {
        static::deleting(static function (self $activityType): bool {
            return ! $activityType->isProtectedSystemRecord();
        });
    }

    /**
     * Configure activity logging options for supporting activity types.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
