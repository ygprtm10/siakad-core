<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical reference model for employee active statuses (Status Keaktifan / ms-statusaktif).
 */
class RefEmployeeActiveStatus extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_employee_active_statuses';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_exit_status' => false,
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
        'is_exit_status',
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
            'is_exit_status' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    /**
     * Prevent accidental deletion of protected core system statuses (AA, TA).
     */
    protected static function booted(): void
    {
        static::deleting(static function (self $status): bool {
            return ! $status->is_system;
        });
    }

    /**
     * Configure activity logging options for employee active statuses.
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
