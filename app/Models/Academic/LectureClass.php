<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Offered lecture class (Kelas Kuliah / list-kelas) under SIM Akademik
 * Perkuliahan > Data Kelas, normalizing lecturer assignments, weekly schedules,
 * and multi-unit distribution pivots (Sebaran Prodi, Sistem Kuliah, Kelas Mahasiswa).
 */
class LectureClass extends Model
{
    use HasUnitScope;
    use LogsActivity;

    public const CLASS_TYPE_CASE_METHOD = 'case_method';

    public const CLASS_TYPE_TEAM_BASED_PROJECT = 'team_based_project';

    public const CLASS_TYPE_REGULAR = 'regular';

    public const TEACHING_METHOD_SINGLE = 'single';

    public const TEACHING_METHOD_TEAM = 'team';

    public const LEARNING_METHOD_OFFLINE = 'offline';

    public const LEARNING_METHOD_ONLINE = 'online';

    public const LEARNING_METHOD_HYBRID = 'hybrid';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_classes';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'curriculum_year' => '2026',
        'capacity' => 50,
        'enrolled_count' => 0,
        'class_type' => self::CLASS_TYPE_CASE_METHOD,
        'meeting_count' => 16,
        'is_impactful_campus' => false,
        'teaching_method' => self::TEACHING_METHOD_SINGLE,
        'is_biweekly_schedule' => false,
        'is_grade_locked' => false,
        'is_grade_published' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'study_program_id',
        'curriculum_year',
        'course_id',
        'name',
        'lecture_system_id',
        'student_class_id',
        'capacity',
        'enrolled_count',
        'class_type',
        'start_date',
        'end_date',
        'meeting_count',
        'is_impactful_campus',
        'teaching_method',
        'is_biweekly_schedule',
        'is_grade_locked',
        'is_grade_published',
        'grade_locked_at',
        'grade_locked_by',
        'grade_locked_by_name',
        'grade_published_at',
        'grades_recalculated_at',
        'contract_content',
        'contract_document_path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'study_program_id' => 'integer',
            'course_id' => 'integer',
            'lecture_system_id' => 'integer',
            'student_class_id' => 'integer',
            'capacity' => 'integer',
            'enrolled_count' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'meeting_count' => 'integer',
            'is_impactful_campus' => 'boolean',
            'is_biweekly_schedule' => 'boolean',
            'is_grade_locked' => 'boolean',
            'is_grade_published' => 'boolean',
            'grade_locked_at' => 'datetime',
            'grade_locked_by' => 'integer',
            'grade_published_at' => 'datetime',
            'grades_recalculated_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for lecture classes.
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
     * Get the user who last locked grades on this class.
     *
     * @return BelongsTo<User, $this>
     */
    public function gradeLockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grade_locked_by');
    }

    /**
     * Get the owning academic period.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the owning study program (Prodi Pengampu).
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the offered course (Mata Kuliah).
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the primary lecture system (Sistem Kuliah).
     *
     * @return BelongsTo<RefLearningSystem, $this>
     */
    public function lectureSystem(): BelongsTo
    {
        return $this->belongsTo(RefLearningSystem::class, 'lecture_system_id');
    }

    /**
     * Get the optional student class/group reference (Kelas Mahasiswa).
     *
     * @return BelongsTo<RefClassSection, $this>
     */
    public function studentClass(): BelongsTo
    {
        return $this->belongsTo(RefClassSection::class, 'student_class_id');
    }

    /**
     * Get assigned teaching lecturers ordered by sort_order.
     *
     * @return HasMany<LectureClassLecturer, $this>
     */
    public function lecturers(): HasMany
    {
        return $this->hasMany(LectureClassLecturer::class, 'lecture_class_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get weekly meeting schedules ordered by sort_order.
     *
     * @return HasMany<LectureClassWeeklySchedule, $this>
     */
    public function weeklySchedules(): HasMany
    {
        return $this->hasMany(LectureClassWeeklySchedule::class, 'lecture_class_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get dated lecture sessions imported or scheduled for this class.
     *
     * @return HasMany<LectureClassSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(LectureClassSession::class, 'lecture_class_id')
            ->orderBy('session_number')
            ->orderBy('group_number');
    }

    /**
     * Get class-level grade composition components ordered by sort_order ascending.
     *
     * @return HasMany<LectureClassEvaluationComponent, $this>
     */
    public function evaluationComponents(): HasMany
    {
        return $this->hasMany(LectureClassEvaluationComponent::class, 'lecture_class_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get student enrollments and final grades for this lecture class ordered by NIM.
     *
     * @return HasMany<LectureClassEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(LectureClassEnrollment::class, 'lecture_class_id')
            ->orderBy('student_nim')
            ->orderBy('id');
    }

    /**
     * Get grading history log entries ordered newest first.
     *
     * @return HasMany<LectureClassGradeLog, $this>
     */
    public function gradeLogs(): HasMany
    {
        return $this->hasMany(LectureClassGradeLog::class, 'lecture_class_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Get scheduled exam sessions for this lecture class ordered by date and start time.
     *
     * @return HasMany<LectureClassExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(LectureClassExam::class, 'lecture_class_id')
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->orderBy('group_number');
    }

    /**
     * Get per-component student score change logs ordered newest first.
     *
     * @return HasMany<LectureClassStudentScoreLog, $this>
     */
    public function scoreLogs(): HasMany
    {
        return $this->hasMany(LectureClassStudentScoreLog::class, 'lecture_class_id')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    /**
     * Get grade composition history records ordered newest first.
     *
     * @return HasMany<LectureClassCompositionHistory, $this>
     */
    public function compositionHistories(): HasMany
    {
        return $this->hasMany(LectureClassCompositionHistory::class, 'lecture_class_id')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id');
    }

    /**
     * Get student questionnaire responses submitted for this lecture class.
     *
     * @return HasMany<LectureClassQuestionnaireAnswer, $this>
     */
    public function questionnaireAnswers(): HasMany
    {
        return $this->hasMany(LectureClassQuestionnaireAnswer::class, 'lecture_class_id');
    }

    /**
     * Get study programs included in Sebaran Program Studi.
     *
     * @return BelongsToMany<StudyProgram, $this>
     */
    public function distributedStudyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(
            StudyProgram::class,
            'lecture_class_study_programs',
            'lecture_class_id',
            'study_program_id',
        )
            ->withoutUnitScope()
            ->withTimestamps();
    }

    /**
     * Get lecture systems included in Sebaran Sistem Kuliah.
     *
     * @return BelongsToMany<RefLearningSystem, $this>
     */
    public function distributedLectureSystems(): BelongsToMany
    {
        return $this->belongsToMany(
            RefLearningSystem::class,
            'lecture_class_lecture_systems',
            'lecture_class_id',
            'lecture_system_id',
        )->withTimestamps();
    }

    /**
     * Get student classes included in Sebaran Kelas Mahasiswa.
     *
     * @return BelongsToMany<RefClassSection, $this>
     */
    public function distributedStudentClasses(): BelongsToMany
    {
        return $this->belongsToMany(
            RefClassSection::class,
            'lecture_class_student_classes',
            'lecture_class_id',
            'student_class_id',
        )->withTimestamps();
    }

    /**
     * Resolve effective course credits as a float value.
     */
    public function getEffectiveCreditsAttribute(): float
    {
        $course = $this->course;

        if (! $course instanceof Course) {
            return 0.0;
        }

        $credits = (float) ($course->credits ?? 0);

        return $credits > 0 ? $credits : (float) ($course->total_credits ?? 0);
    }

    /**
     * Format the course label with credits: "{code} - {name} (2.00 SKS)".
     */
    public function getCourseDisplayLabelAttribute(): string
    {
        $course = $this->course;

        if (! $course instanceof Course) {
            return '-';
        }

        return sprintf(
            '%s - %s (%s SKS)',
            $course->code,
            $course->name,
            number_format($this->effective_credits, 2, '.', ''),
        );
    }

    /**
     * Resolve localized class type label.
     */
    public function getClassTypeLabelAttribute(): string
    {
        return match ((string) $this->class_type) {
            self::CLASS_TYPE_TEAM_BASED_PROJECT => __('academic.class_data.lecture_classes.class_types.team_based_project'),
            self::CLASS_TYPE_REGULAR => __('academic.class_data.lecture_classes.class_types.regular'),
            default => __('academic.class_data.lecture_classes.class_types.case_method'),
        };
    }

    /**
     * Resolve localized teaching method label.
     */
    public function getTeachingMethodLabelAttribute(): string
    {
        return match ((string) $this->teaching_method) {
            self::TEACHING_METHOD_TEAM => __('academic.class_data.lecture_classes.teaching_methods.team'),
            default => __('academic.class_data.lecture_classes.teaching_methods.single'),
        };
    }

    /**
     * Format start_date in localized long date format (e.g. "14 September 2026").
     */
    public function getFormattedStartDateAttribute(): ?string
    {
        return $this->start_date?->locale(app()->getLocale())->translatedFormat('j F Y');
    }

    /**
     * Format end_date in localized long date format (e.g. "1 Januari 2027").
     */
    public function getFormattedEndDateAttribute(): ?string
    {
        return $this->end_date?->locale(app()->getLocale())->translatedFormat('j F Y');
    }

    /**
     * Return stacked lecturer names for list table presentation.
     */
    public function getLecturerNamesSummaryAttribute(): string
    {
        if ($this->lecturers->isEmpty()) {
            return '-';
        }

        $names = $this->lecturers
            ->map(static fn (LectureClassLecturer $item): ?string => $item->employee?->full_name_with_titles)
            ->filter(static fn (?string $name): bool => filled($name))
            ->values()
            ->all();

        return $names !== [] ? implode("\n", $names) : '-';
    }

    /**
     * Resolve the public URL for the uploaded contract PDF document if present on disk.
     */
    public function getContractDocumentUrlAttribute(): ?string
    {
        $normalized = Employee::normalizePublicStoragePath($this->contract_document_path);

        if ($normalized === null || ! Storage::disk('public')->exists($normalized)) {
            return null;
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Resolve the clean filename for the uploaded contract PDF document.
     */
    public function getContractDocumentFilenameAttribute(): ?string
    {
        $normalized = Employee::normalizePublicStoragePath($this->contract_document_path);

        return $normalized !== null ? basename($normalized) : null;
    }
}
