<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Class student enrollment and calculated final grade record for a LectureClass
 * (used by Pemutihan Nilai and Kelas Kuliah > Nilai Perkuliahan).
 */
class LectureClassEnrollment extends Model
{
    use LogsActivity;

    public const KRS_STATUS_APPROVED = 'approved';

    public const KRS_STATUS_PENDING = 'pending';

    public const LOCK_SOURCE_CLASS = 'class';

    public const LOCK_SOURCE_FINAL_THESIS = 'final_thesis';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_enrollments';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'krs_status' => self::KRS_STATUS_APPROVED,
        'attended_sessions_count' => 0,
        'attendance_pct' => 0.00,
        'is_default_grade' => false,
        'is_krs_edited' => false,
        'is_grade_deferred' => false,
        'is_used_in_transcript' => true,
        'is_in_transcript' => false,
        'is_retake' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'student_id',
        'student_nim',
        'student_name',
        'study_program_id',
        'entry_year',
        'krs_status',
        'group_number',
        'attended_sessions_count',
        'attendance_pct',
        'final_score',
        'grade_letter',
        'grade_point',
        'is_passed',
        'is_default_grade',
        'is_krs_edited',
        'is_grade_deferred',
        'is_grade_locked_override',
        'grade_lock_source',
        'grade_locked_by',
        'grade_locked_by_name',
        'is_used_in_transcript',
        'is_in_transcript',
        'is_retake',
        'notes',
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
            'student_id' => 'integer',
            'study_program_id' => 'integer',
            'group_number' => 'integer',
            'attended_sessions_count' => 'integer',
            'attendance_pct' => 'decimal:2',
            'final_score' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_passed' => 'boolean',
            'is_default_grade' => 'boolean',
            'is_krs_edited' => 'boolean',
            'is_grade_deferred' => 'boolean',
            'is_grade_locked_override' => 'boolean',
            'grade_locked_by' => 'integer',
            'is_used_in_transcript' => 'boolean',
            'is_in_transcript' => 'boolean',
            'is_retake' => 'boolean',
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
     * Resolve effective grade-lock status honoring per-enrollment Sunting KRS override
     * before falling back to LectureClass.is_grade_locked.
     */
    public function getEffectiveGradeLockedAttribute(): bool
    {
        if ($this->is_grade_locked_override !== null) {
            return (bool) $this->is_grade_locked_override;
        }

        return (bool) ($this->lectureClass?->is_grade_locked ?? false);
    }

    /**
     * Get the user who locked this enrollment grade.
     *
     * @return BelongsTo<User, $this>
     */
    public function gradeLockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grade_locked_by');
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
     * Get the optional linked Student master record.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the optional student study program reference.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get per-component student scores belonging to this enrollment.
     *
     * @return HasMany<LectureClassStudentScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(LectureClassStudentScore::class, 'lecture_class_enrollment_id');
    }

    /**
     * Get per-component student score audit logs ordered newest first.
     *
     * @return HasMany<LectureClassStudentScoreLog, $this>
     */
    public function scoreLogs(): HasMany
    {
        return $this->hasMany(LectureClassStudentScoreLog::class, 'lecture_class_enrollment_id')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    /**
     * Get student session impressions submitted under this enrollment.
     *
     * @return HasMany<LectureClassSessionImpression, $this>
     */
    public function impressions(): HasMany
    {
        return $this->hasMany(LectureClassSessionImpression::class, 'lecture_class_enrollment_id');
    }

    /**
     * Get exam participant assignments for this enrollment.
     *
     * @return HasMany<LectureClassExamParticipant, $this>
     */
    public function examParticipants(): HasMany
    {
        return $this->hasMany(LectureClassExamParticipant::class, 'lecture_class_enrollment_id');
    }
}
