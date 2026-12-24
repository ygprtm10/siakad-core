<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-session student attendance record (Presensi Mahasiswa) for a LectureClassSession,
 * supporting both linked academic_students records and snapshot NIM/name fields.
 */
class LectureClassSessionStudentAttendance extends Model
{
    use LogsActivity;

    public const STATUS_PRESENT = 'present';

    public const STATUS_EXCUSED = 'excused';

    public const STATUS_SICK = 'sick';

    public const STATUS_ABSENT = 'absent';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_session_student_attendances';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_valid' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_session_id',
        'student_id',
        'student_nim',
        'student_name',
        'status',
        'notes',
        'is_valid',
        'validated_at',
        'recorded_at',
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
            'student_id' => 'integer',
            'is_valid' => 'boolean',
            'validated_at' => 'datetime',
            'recorded_at' => 'datetime',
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
     * Get the optional linked student profile.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Resolve student NIM from snapshot column or linked student record.
     */
    public function getResolvedNimAttribute(): string
    {
        return (string) ($this->student_nim ?: $this->student?->nim ?: '-');
    }

    /**
     * Resolve student full name from snapshot column or linked student record.
     */
    public function getResolvedNameAttribute(): string
    {
        return (string) ($this->student_name ?: $this->student?->full_name ?: '-');
    }
}
