<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for faculty departments (Jurusan / list-jurusan).
 */
class RefDepartment extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_departments';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_faculty_id',
        'code',
        'name',
        'name_en',
        'short_name',
        'address',
        'phone',
        'established_period_id',
        'establishment_permit_number',
        'establishment_permit_date',
        'head_of_department_name',
        'secretary_of_department_name',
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
            'establishment_permit_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for departments.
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
     * Get the faculty that owns this department.
     *
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'ref_faculty_id');
    }

    /**
     * Get the academic period when this department was established.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function establishedPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'established_period_id');
    }

    /**
     * Get a formatted display label for the established academic period.
     */
    public function getEstablishedPeriodLabelAttribute(): ?string
    {
        $period = $this->establishedPeriod;

        if (! $period instanceof AcademicPeriod) {
            return null;
        }

        return sprintf('%s — %s', $period->code, $period->name);
    }
}
