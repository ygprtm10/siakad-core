<?php

namespace App\Models\Academic;

use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefMeetingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Dated per-session lecture schedule belonging to a LectureClass.
 * Imported via Import Jadwal Perkuliahan and future-ready for Jadwal Perkuliahan
 * and Presensi Kelas modules.
 */
class LectureClassSession extends Model
{
    use LogsActivity;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_STARTED = 'started';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_RESCHEDULED = 'rescheduled';

    public const COMPLETION_SOURCE_LECTURER_MANUAL = 'lecturer_manual';

    public const COMPLETION_SOURCE_EDLINK = 'edlink';

    /**
     * Session statuses that protect a lecture class from collective date sync.
     *
     * @var list<string>
     */
    public const PROTECTED_STATUSES = [
        self::STATUS_STARTED,
        self::STATUS_COMPLETED,
        self::STATUS_RESCHEDULED,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_sessions';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'group_number' => 1,
        'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
        'status' => self::STATUS_SCHEDULED,
        'has_attendance' => false,
        'is_attendance_on_time' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'session_number',
        'session_date',
        'start_time',
        'end_time',
        'group_number',
        'meeting_type_id',
        'learning_method',
        'room_id',
        'lecture_hours',
        'status',
        'completion_source',
        'has_attendance',
        'is_attendance_on_time',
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
            'session_number' => 'integer',
            'session_date' => 'date',
            'group_number' => 'integer',
            'meeting_type_id' => 'integer',
            'room_id' => 'integer',
            'lecture_hours' => 'integer',
            'has_attendance' => 'boolean',
            'is_attendance_on_time' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for lecture class sessions.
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
     * Get the owning lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the optional meeting type reference (Jenis Pertemuan).
     *
     * @return BelongsTo<RefMeetingType, $this>
     */
    public function meetingType(): BelongsTo
    {
        return $this->belongsTo(RefMeetingType::class, 'meeting_type_id');
    }

    /**
     * Get the optional classroom reference (Ruang Kuliah).
     *
     * @return BelongsTo<RefClassroom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'room_id');
    }

    /**
     * Get teaching lecturers assigned to this dated session.
     *
     * @return BelongsToMany<Employee, $this>
     */
    public function lecturers(): BelongsToMany
    {
        return $this->belongsToMany(
            Employee::class,
            'lecture_class_session_lecturers',
            'lecture_class_session_id',
            'employee_id',
        )
            ->withoutUnitScope()
            ->withTimestamps();
    }
}
