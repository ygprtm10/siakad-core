<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical reference model for functional positions (Jabatan Fungsional / ms-jabfung).
 */
class RefFunctionalPosition extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_functional_positions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_employee_type_id',
        'code',
        'name',
        'max_credits',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_employee_type_id' => 'integer',
            'max_credits' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for functional positions.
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
     * Employee type backing the dynamic academic position category.
     *
     * @return BelongsTo<RefEmployeeType, $this>
     */
    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(RefEmployeeType::class, 'ref_employee_type_id');
    }
}
