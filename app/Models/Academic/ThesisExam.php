<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Thesis examination assignment record (Ujian Tugas Akhir) for an employee,
 * supporting both Proposal and Tugas Akhir defense stages with multiple roles.
 */
class ThesisExam extends Model
{
    use LogsActivity;

    public const STAGE_PROPOSAL = 'Proposal';

    public const STAGE_FINAL = 'Tugas Akhir';

    /**
     * The table associated with the model.
     */
    protected $table = 'thesis_exams';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'exam_stage' => self::STAGE_PROPOSAL,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'student_id',
        'student_nim',
        'student_name',
        'exam_date',
        'start_time',
        'end_time',
        'exam_stage',
        'roles',
        'title',
        'room_name',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'roles' => 'array',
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
     * Format the examination date (e.g. "Kamis, 2 Jul 2026").
     */
    public function getFormattedDateAttribute(): string
    {
        if ($this->exam_date === null) {
            return '-';
        }

        $dayName = TeachingSchedule::dayName((int) $this->exam_date->isoWeekday());
        $datePart = $this->exam_date->locale(app()->getLocale())->translatedFormat('j M Y');

        return sprintf('%s, %s', $dayName, $datePart);
    }

    /**
     * Format the start-to-end exam time range (e.g. "13:00 - 14:00").
     */
    public function getTimeRangeAttribute(): string
    {
        return sprintf(
            '%s - %s',
            TeachingSchedule::formatTime($this->start_time),
            TeachingSchedule::formatTime($this->end_time),
        );
    }

    /**
     * Resolve student NIM preferring the linked student relation with fallback to student_nim.
     */
    public function getResolvedStudentNimAttribute(): string
    {
        $student = $this->student;

        if ($student instanceof Student && filled($student->nim)) {
            return (string) $student->nim;
        }

        return filled($this->student_nim) ? (string) $this->student_nim : '-';
    }

    /**
     * Resolve student name preferring the linked student relation with fallback to student_name.
     */
    public function getResolvedStudentNameAttribute(): ?string
    {
        $student = $this->student;

        if ($student instanceof Student && filled($student->full_name)) {
            return (string) $student->full_name;
        }

        return filled($this->student_name) ? (string) $this->student_name : null;
    }

    /**
     * Build ordered multi-line role + exam stage lines (e.g. ["Pembimbing", "Penguji", "Proposal"]).
     *
     * @return list<string>
     */
    public function getRoleLinesAttribute(): array
    {
        $rawRoles = $this->roles;
        $roles = [];

        if (is_array($rawRoles)) {
            foreach ($rawRoles as $role) {
                if (is_scalar($role) && trim((string) $role) !== '') {
                    $roles[] = trim((string) $role);
                }
            }
        } elseif (is_string($rawRoles) && trim($rawRoles) !== '') {
            $roles[] = trim($rawRoles);
        }

        if (filled($this->exam_stage)) {
            $roles[] = trim((string) $this->exam_stage);
        }

        return $roles;
    }

    /**
     * Get the employee assigned to this thesis examination.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Get the optional linked student record for this thesis examination.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }
}
