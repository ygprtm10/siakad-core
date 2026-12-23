<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Teaching lecturer assignment pivot model for a LectureClass (Dosen Pengajar).
 */
class LectureClassLecturer extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_lecturers';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_primary' => true,
        'is_questionnaire_active' => true,
        'sort_order' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'employee_id',
        'reporting_substitute_employee_id',
        'is_primary',
        'is_questionnaire_active',
        'sks_load',
        'schedule_ids',
        'session_numbers',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_id' => 'integer',
            'employee_id' => 'integer',
            'reporting_substitute_employee_id' => 'integer',
            'is_primary' => 'boolean',
            'is_questionnaire_active' => 'boolean',
            'sks_load' => 'decimal:2',
            'schedule_ids' => 'array',
            'session_numbers' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options.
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
     * Get the parent lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the assigned lecturer/employee.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Get the optional reporting substitute lecturer (Dosen Pengganti Pelaporan).
     *
     * @return BelongsTo<Employee, $this>
     */
    public function reportingSubstitute(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reporting_substitute_employee_id')->withoutUnitScope();
    }

    /**
     * Return "{nip} - {full_name_with_titles}" display label.
     */
    public function getEmployeeDisplayLabelAttribute(): string
    {
        $employee = $this->employee;

        if (! $employee instanceof Employee) {
            return '-';
        }

        $identifier = filled($employee->nip)
            ? (string) $employee->nip
            : (filled($employee->nidn) ? (string) $employee->nidn : '-');

        return sprintf('%s - %s', $identifier, $employee->full_name_with_titles);
    }

    /**
     * Return "{nip} - {full_name_with_titles}" for the reporting substitute lecturer when set.
     */
    public function getReportingSubstituteDisplayLabelAttribute(): ?string
    {
        $substitute = $this->reportingSubstitute;

        if (! $substitute instanceof Employee) {
            return null;
        }

        $identifier = filled($substitute->nip)
            ? (string) $substitute->nip
            : (filled($substitute->nidn) ? (string) $substitute->nidn : '-');

        return sprintf('%s - %s', $identifier, $substitute->full_name_with_titles);
    }
}
