<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Offered Kampus Berdampak lecture class (Kelas Kuliah Kampus Berdampak / list-kelaskm).
 */
class KmClass extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'km_classes';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'capacity' => 30,
        'meeting_count' => 16,
        'is_grades_locked' => false,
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
        'capacity',
        'meeting_count',
        'registration_close_date',
        'start_date',
        'end_date',
        'regular_lecture_class_id',
        'is_grades_locked',
        'grades_locked_at',
        'grades_locked_by',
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
            'capacity' => 'integer',
            'meeting_count' => 'integer',
            'registration_close_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'regular_lecture_class_id' => 'integer',
            'is_grades_locked' => 'boolean',
            'grades_locked_at' => 'datetime',
            'grades_locked_by' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for Kampus Berdampak classes.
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
     * Get the owning academic period.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the hosting study program (Prodi Pengampu).
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the offered course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the optional paired regular lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function regularLectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'regular_lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the user who locked grades for this class.
     *
     * @return BelongsTo<User, $this>
     */
    public function gradesLockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grades_locked_by');
    }

    /**
     * Get schedule slots (1..4) ordered by slot_number.
     *
     * @return HasMany<KmClassSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(KmClassSchedule::class, 'km_class_id')->orderBy('slot_number');
    }

    /**
     * Get assigned lecturers ordered with coordinators first.
     *
     * @return HasMany<KmClassLecturer, $this>
     */
    public function lecturers(): HasMany
    {
        return $this->hasMany(KmClassLecturer::class, 'km_class_id')
            ->orderByDesc('is_coordinator')
            ->orderBy('id');
    }

    /**
     * Get enrolled students for this class.
     *
     * @return HasMany<KmClassEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(KmClassEnrollment::class, 'km_class_id')->orderBy('id');
    }

    /**
     * Resolve effective course credits as integer/float.
     */
    public function getEffectiveCreditsAttribute(): int
    {
        $course = $this->course;
        if (! $course instanceof Course) {
            return 0;
        }

        $credits = (int) round((float) ($course->credits ?? 0));

        return $credits > 0 ? $credits : (int) ($course->total_credits ?? 0);
    }

    /**
     * Format stacked lecturer names for table display.
     */
    public function getLecturerNamesSummaryAttribute(): string
    {
        if ($this->lecturers->isEmpty()) {
            return '-';
        }

        $names = $this->lecturers
            ->map(static fn (KmClassLecturer $row): ?string => $row->employee?->full_name_with_titles)
            ->filter(static fn (?string $name): bool => filled($name))
            ->values()
            ->all();

        return $names !== [] ? implode("\n", $names) : '-';
    }

    /**
     * Format weekly schedule summary lines for table display.
     */
    public function getWeeklyScheduleSummaryAttribute(): string
    {
        $lines = $this->schedules
            ->map(static fn (KmClassSchedule $schedule): ?string => $schedule->formatted_schedule)
            ->filter(static fn (?string $line): bool => filled($line))
            ->values()
            ->all();

        return $lines !== [] ? implode("\n", $lines) : '-';
    }

    /**
     * Format concise display label for selects and headers.
     */
    public function getDisplayLabelAttribute(): string
    {
        $courseCode = (string) ($this->course?->code ?? '-');
        $courseName = (string) ($this->course?->name ?? '-');

        return sprintf('%s - %s (%s)', $courseCode, $courseName, (string) $this->name);
    }
}
