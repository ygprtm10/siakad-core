<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-session lecturer assignment and attendance record (Dosen Pengajar & Presensi Dosen)
 * linked to a LectureClassSession and canonical Employee (academic_lecturers).
 */
class LectureClassSessionLecturer extends Model
{
    use LogsActivity;

    public const STATUS_PRESENT = 'present';

    public const STATUS_EXCUSED = 'excused';

    public const STATUS_SICK = 'sick';

    public const STATUS_ABSENT = 'absent';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_session_lecturers';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_substitute' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_session_id',
        'employee_id',
        'is_substitute',
        'attendance_status',
        'attendance_notes',
        'attendance_recorded_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_session_id' => 'integer',
            'employee_id' => 'integer',
            'is_substitute' => 'boolean',
            'attendance_recorded_at' => 'datetime',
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
     * Get the parent lecture class session.
     *
     * @return BelongsTo<LectureClassSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(LectureClassSession::class, 'lecture_class_session_id');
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
}
