<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for attendance statuses (Status Hadir / ms-statushadir).
 */
class RefAttendanceStatus extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_attendance_statuses';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_counted_present' => false,
        'applies_to_lecturer' => false,
        'applies_to_student' => true,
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
        'is_counted_present',
        'applies_to_lecturer',
        'applies_to_student',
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
            'is_counted_present' => 'boolean',
            'applies_to_lecturer' => 'boolean',
            'applies_to_student' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    /**
     * Prevent accidental deletion of protected core system attendance statuses.
     */
    protected static function booted(): void
    {
        static::deleting(static function (self $attendanceStatus): bool {
            return ! $attendanceStatus->is_system;
        });
    }

    /**
     * Configure activity logging options for attendance statuses.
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
