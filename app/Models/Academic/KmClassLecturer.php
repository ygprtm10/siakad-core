<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Teaching lecturer assignment for a Kampus Berdampak class.
 */
class KmClassLecturer extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'km_class_lecturers';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_coordinator' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'km_class_id',
        'employee_id',
        'is_coordinator',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'km_class_id' => 'integer',
            'employee_id' => 'integer',
            'is_coordinator' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for class lecturer assignments.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the owning Kampus Berdampak class.
     *
     * @return BelongsTo<KmClass, $this>
     */
    public function kmClass(): BelongsTo
    {
        return $this->belongsTo(KmClass::class, 'km_class_id')->withoutUnitScope();
    }

    /**
     * Get the assigned employee/lecturer.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }
}
