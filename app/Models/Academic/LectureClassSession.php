<?php

namespace App\Models\Academic;

use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefMeetingType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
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
        'room_notes',
        'lecture_hours',
        'credits',
        'location',
        'planned_topic',
        'actual_topic',
        'material_attachments',
        'material_url',
        'attendance_document_path',
        'journal_document_path',
        'notes',
        'topic_filled_by_employee_id',
        'topic_filled_by_user_id',
        'topic_filled_at',
        'started_at',
        'completed_at',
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
            'credits' => 'decimal:2',
            'material_attachments' => 'array',
            'topic_filled_by_employee_id' => 'integer',
            'topic_filled_by_user_id' => 'integer',
            'topic_filled_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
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
            ->withPivot([
                'id',
                'is_substitute',
                'attendance_status',
                'attendance_notes',
                'attendance_recorded_at',
            ])
            ->withTimestamps();
    }

    /**
     * Get detailed session-lecturer assignment and attendance records.
     *
     * @return HasMany<LectureClassSessionLecturer, $this>
     */
    public function sessionLecturers(): HasMany
    {
        return $this->hasMany(LectureClassSessionLecturer::class, 'lecture_class_session_id')
            ->orderBy('is_substitute')
            ->orderBy('id');
    }

    /**
     * Get the employee who first recorded actual_topic (Pengisi Materi).
     *
     * @return BelongsTo<Employee, $this>
     */
    public function topicFilledByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'topic_filled_by_employee_id')->withoutUnitScope();
    }

    /**
     * Get the user fallback who first recorded actual_topic (Pengisi Materi).
     *
     * @return BelongsTo<User, $this>
     */
    public function topicFilledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'topic_filled_by_user_id');
    }

    /**
     * Get student attendance rows for this session (Presensi Mahasiswa).
     *
     * @return HasMany<LectureClassSessionStudentAttendance, $this>
     */
    public function studentAttendances(): HasMany
    {
        return $this->hasMany(LectureClassSessionStudentAttendance::class, 'lecture_class_session_id')
            ->orderBy('student_nim')
            ->orderBy('id');
    }

    /**
     * Get student impression entries for this session (Kesan Perkuliahan).
     *
     * @return HasMany<LectureClassSessionImpression, $this>
     */
    public function impressions(): HasMany
    {
        return $this->hasMany(LectureClassSessionImpression::class, 'lecture_class_session_id')
            ->orderBy('id');
    }

    /**
     * Resolve effective session credits, falling back to the owning course credits when null.
     */
    public function getEffectiveCreditsAttribute(): float
    {
        if ($this->credits !== null) {
            return (float) $this->credits;
        }

        return $this->lectureClass?->effective_credits ?? 0.0;
    }

    /**
     * Format session_date in localized long date format (e.g. "22 Desember 2026").
     */
    public function getFormattedSessionDateAttribute(): ?string
    {
        return $this->session_date?->locale(app()->getLocale())->translatedFormat('j F Y');
    }

    /**
     * Return formatted time interval "HH:MM - HH:MM".
     */
    public function getTimeRangeAttribute(): string
    {
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        return trim(sprintf('%s - %s', $start, $end), ' -');
    }

    /**
     * Format room label as "{code} - {name}" or null when no room is assigned.
     */
    public function getRoomDisplayLabelAttribute(): ?string
    {
        $room = $this->room;

        if (! $room instanceof RefClassroom) {
            return null;
        }

        return sprintf('%s - %s', $room->code, $room->name);
    }

    /**
     * Resolve public URL for the uploaded attendance document (Dokumen Presensi).
     */
    public function getAttendanceDocumentUrlAttribute(): ?string
    {
        if (blank($this->attendance_document_path)) {
            return null;
        }

        return Storage::disk('public')->url((string) $this->attendance_document_path);
    }

    /**
     * Resolve display filename for the uploaded attendance document.
     */
    public function getAttendanceDocumentFilenameAttribute(): ?string
    {
        if (blank($this->attendance_document_path)) {
            return null;
        }

        return basename((string) $this->attendance_document_path);
    }

    /**
     * Resolve public URL for the uploaded journal document (Dokumen Jurnal).
     */
    public function getJournalDocumentUrlAttribute(): ?string
    {
        if (blank($this->journal_document_path)) {
            return null;
        }

        return Storage::disk('public')->url((string) $this->journal_document_path);
    }

    /**
     * Resolve display filename for the uploaded journal document.
     */
    public function getJournalDocumentFilenameAttribute(): ?string
    {
        if (blank($this->journal_document_path)) {
            return null;
        }

        return basename((string) $this->journal_document_path);
    }

    /**
     * Resolve normalized attachment metadata list for material_attachments.
     *
     * @return list<array{path: string, url: string, name: string}>
     */
    public function getMaterialAttachmentItemsAttribute(): array
    {
        $raw = $this->material_attachments;

        if (! is_array($raw)) {
            return [];
        }

        $items = [];

        foreach ($raw as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }

            $trimmed = trim($path);
            $items[] = [
                'path' => $trimmed,
                'url' => Storage::disk('public')->url($trimmed),
                'name' => basename($trimmed),
            ];
        }

        return $items;
    }
}
