<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical reference model for student statuses (Status Mahasiswa / ms-statusmhs).
 */
class RefStudentStatus extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_student_statuses';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'can_be_requested' => false,
        'is_active' => true,
        'is_attending_lecture' => false,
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
        'can_be_requested',
        'is_active',
        'is_attending_lecture',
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
            'can_be_requested' => 'boolean',
            'is_active' => 'boolean',
            'is_attending_lecture' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    /**
     * Prevent accidental deletion of protected core system student statuses.
     */
    protected static function booted(): void
    {
        static::deleting(static function (self $studentStatus): bool {
            return ! $studentStatus->is_system;
        });
    }

    /**
     * Configure activity logging options for student statuses.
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
