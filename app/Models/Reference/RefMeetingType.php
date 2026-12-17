<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for meeting types (Jenis Pertemuan / ms-jenispertemuan).
 */
class RefMeetingType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_meeting_types';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_exam' => false,
        'counts_as_meeting' => true,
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
        'short_name',
        'is_exam',
        'counts_as_meeting',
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
            'is_exam' => 'boolean',
            'counts_as_meeting' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    /**
     * Prevent accidental deletion of protected core system meeting types.
     */
    protected static function booted(): void
    {
        static::deleting(static function (self $meetingType): bool {
            return ! $meetingType->is_system;
        });
    }

    /**
     * Configure activity logging options for meeting types.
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
