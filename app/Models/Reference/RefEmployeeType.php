<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical reference model for employee types (Jenis Pegawai / ms-jenispeg).
 */
class RefEmployeeType extends Model
{
    use LogsActivity;

    public const POSITION_TYPE_LECTURER = 'lecturer';

    public const POSITION_TYPE_STAFF = 'staff';

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_employee_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'position_type',
        'code',
        'name',
    ];

    /**
     * Configure activity logging options for employee types.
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
     * Get localized position type options for forms and filters.
     *
     * @return array<string, string>
     */
    public static function positionTypeOptions(): array
    {
        return [
            self::POSITION_TYPE_LECTURER => __('academic.employee_references.position_types.lecturer'),
            self::POSITION_TYPE_STAFF => __('academic.employee_references.position_types.staff'),
        ];
    }

    /**
     * Functional positions linked to this employee type.
     *
     * @return HasMany<RefFunctionalPosition, $this>
     */
    public function functionalPositions(): HasMany
    {
        return $this->hasMany(RefFunctionalPosition::class, 'ref_employee_type_id');
    }
}
