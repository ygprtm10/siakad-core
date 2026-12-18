<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Individual dated lecture session (Jadwal Perkuliahan / Jadwal Minggu Ini)
 * linked to a parent TeachingSchedule, Employee, and AcademicPeriod.
 */
class LectureSession extends Model
{
    use LogsActivity;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_sessions';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'session_type' => 'Kuliah',
        'status' => self::STATUS_SCHEDULED,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'teaching_schedule_id',
        'employee_id',
        'ref_academic_period_id',
        'session_date',
        'start_time',
        'end_time',
        'session_type',
        'topic',
        'room_name',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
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
     * Format start time as "HH:MM".
     */
    public function getStartTimeFormattedAttribute(): string
    {
        return TeachingSchedule::formatTime($this->start_time);
    }

    /**
     * Format end time as "HH:MM".
     */
    public function getEndTimeFormattedAttribute(): string
    {
        return TeachingSchedule::formatTime($this->end_time);
    }

    /**
     * Format full day and date for native weekly table group headers (e.g. "Senin, 14 Desember 2026").
     */
    public function getFormattedFullDayDateAttribute(): string
    {
        if ($this->session_date === null) {
            return '-';
        }

        $dayName = TeachingSchedule::dayName((int) $this->session_date->isoWeekday());
        $datePart = $this->session_date->locale(app()->getLocale())->translatedFormat('j F Y');

        return sprintf('%s, %s', $dayName, $datePart);
    }

    /**
     * Format day and date for table rows (e.g. "Selasa, 15 Sep 2026").
     */
    public function getFormattedDayDateAttribute(): string
    {
        if ($this->session_date === null) {
            return '-';
        }

        $dayName = TeachingSchedule::dayName((int) $this->session_date->isoWeekday());
        $datePart = $this->session_date->locale(app()->getLocale())->translatedFormat('j M Y');

        return sprintf('%s, %s', $dayName, $datePart);
    }

    /**
     * Format short date for printable A4 rows (e.g. "15 Sep 2026").
     */
    public function getFormattedShortDateAttribute(): string
    {
        if ($this->session_date === null) {
            return '-';
        }

        return $this->session_date->locale(app()->getLocale())->translatedFormat('j M Y');
    }

    /**
     * Localized weekday name derived from session_date.
     */
    public function getSessionDayNameAttribute(): string
    {
        if ($this->session_date === null) {
            return '-';
        }

        return TeachingSchedule::dayName((int) $this->session_date->isoWeekday());
    }

    /**
     * Combined course & class label ("{course_code} - {course_name} ({class_name})").
     */
    public function getCourseClassLabelAttribute(): string
    {
        $schedule = $this->teachingSchedule;

        return $schedule instanceof TeachingSchedule
            ? $schedule->course_class_label
            : '-';
    }

    /**
     * Resolve localized display badge label for the session status.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((string) $this->status) {
            self::STATUS_COMPLETED => __('academic.employees.session_statuses.completed'),
            self::STATUS_CANCELLED => __('academic.employees.session_statuses.cancelled'),
            default => __('academic.employees.session_statuses.scheduled'),
        };
    }

    /**
     * Resolve Filament semantic badge color for the session status.
     */
    public function getStatusColorAttribute(): string
    {
        return match ((string) $this->status) {
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'danger',
            default => 'info',
        };
    }

    /**
     * Resolve the room name for session display and A4 printout (respecting online schedules).
     */
    public function getResolvedPrintRoomNameAttribute(): string
    {
        $schedule = $this->teachingSchedule;

        if ($schedule instanceof TeachingSchedule && $schedule->is_online) {
            return __('academic.employees.schedule.online');
        }

        if (filled($this->room_name)) {
            return (string) $this->room_name;
        }

        if ($schedule instanceof TeachingSchedule) {
            return $schedule->resolved_room_label;
        }

        return '-';
    }

    /**
     * Get the parent teaching schedule for this session.
     *
     * @return BelongsTo<TeachingSchedule, $this>
     */
    public function teachingSchedule(): BelongsTo
    {
        return $this->belongsTo(TeachingSchedule::class, 'teaching_schedule_id');
    }

    /**
     * Get the employee teaching this session.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Get the academic period for this session.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }
}
