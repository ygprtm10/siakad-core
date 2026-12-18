<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Future-ready teaching schedule record (Jadwal Mengajar) linked to an employee,
 * academic period, optional study program, and optional classroom reference.
 */
class TeachingSchedule extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'teaching_schedules';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'credits' => 0.00,
        'semester_number' => 1,
        'is_online' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'ref_academic_period_id',
        'study_program_id',
        'classroom_id',
        'room_label',
        'course_code',
        'course_name',
        'credits',
        'semester_number',
        'class_name',
        'day_of_week',
        'start_time',
        'end_time',
        'is_online',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits' => 'decimal:2',
            'semester_number' => 'integer',
            'day_of_week' => 'integer',
            'is_online' => 'boolean',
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
     * Resolve the localized day name for an ISO day number (1 = Monday .. 7 = Sunday).
     */
    public static function dayName(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            1 => __('academic.employees.days.1'),
            2 => __('academic.employees.days.2'),
            3 => __('academic.employees.days.3'),
            4 => __('academic.employees.days.4'),
            5 => __('academic.employees.days.5'),
            6 => __('academic.employees.days.6'),
            7 => __('academic.employees.days.7'),
            default => '-',
        };
    }

    /**
     * Format a database time string ("HH:MM:SS" or "HH:MM") as "HH:MM".
     */
    public static function formatTime(?string $time): string
    {
        if (blank($time)) {
            return '-';
        }

        return substr(trim((string) $time), 0, 5);
    }

    /**
     * Localized weekday name accessor.
     */
    public function getDayNameAttribute(): string
    {
        return self::dayName((int) $this->day_of_week);
    }

    /**
     * Formatted start-to-end time range (e.g. "08:30 - 10:30").
     */
    public function getTimeRangeAttribute(): string
    {
        return sprintf(
            '%s - %s',
            self::formatTime($this->start_time),
            self::formatTime($this->end_time),
        );
    }

    /**
     * Credits formatted using Indonesian comma decimal separator (e.g. "3,00").
     */
    public function getFormattedCreditsCommaAttribute(): string
    {
        return number_format((float) $this->credits, 2, ',', '.');
    }

    /**
     * Credits formatted using dot decimal separator for printed sheets (e.g. "3.00").
     */
    public function getFormattedCreditsDotAttribute(): string
    {
        return number_format((float) $this->credits, 2, '.', '');
    }

    /**
     * Combined course and class display label ("{course_code} - {course_name} ({class_name})").
     */
    public function getCourseClassLabelAttribute(): string
    {
        return sprintf('%s - %s (%s)', $this->course_code, $this->course_name, $this->class_name);
    }

    /**
     * Resolve short study program label for schedule tables and printed sheets.
     */
    public function getResolvedStudyProgramLabelAttribute(): string
    {
        $program = $this->studyProgram;

        if (! $program instanceof StudyProgram) {
            return '-';
        }

        return filled($program->name) ? (string) $program->name : (string) ($program->short_name ?: '-');
    }

    /**
     * Resolve concise room label for teaching schedule table and print output.
     */
    public function getResolvedRoomLabelAttribute(): string
    {
        if (filled($this->room_label)) {
            return (string) $this->room_label;
        }

        $classroom = $this->classroom;

        if ($classroom instanceof RefClassroom) {
            return filled($classroom->code) ? (string) $classroom->code : (string) $classroom->name;
        }

        return $this->is_online ? __('academic.employees.schedule.online') : '-';
    }

    /**
     * Get the employee assigned to this teaching schedule.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Get the academic period for this teaching schedule.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the study program associated with this teaching schedule.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the classroom reference associated with this teaching schedule.
     *
     * @return BelongsTo<RefClassroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'classroom_id');
    }

    /**
     * Get individual lecture sessions generated under this teaching schedule.
     *
     * @return HasMany<LectureSession, $this>
     */
    public function lectureSessions(): HasMany
    {
        return $this->hasMany(LectureSession::class, 'teaching_schedule_id');
    }
}
