<?php

namespace App\Models\Academic;

use App\Enums\DayOfWeek;
use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\StudyProgram;
use App\Settings\AcademicSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Offered course class section for a specific academic period with schedule, room, capacity, and grading weights.
 */
class CourseClass extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_course_classes';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'academic_period_id',
        'study_program_id',
        'course_id',
        'ref_classroom_id',
        'name',
        'capacity',
        'day_of_week',
        'start_time',
        'end_time',
        'grade_weights',
        'is_active',
        'feeder_id',
        'feeder_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'day_of_week' => DayOfWeek::class,
            'grade_weights' => 'array',
            'is_active' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for course classes.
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
     * Return effective grade component weights, falling back to institutional AcademicSettings defaults.
     *
     * @return array{attendance: float, assignment: float, midterm: float, final: float}
     */
    public function getEffectiveGradeWeights(): array
    {
        $weights = is_array($this->grade_weights) && $this->grade_weights !== []
            ? $this->grade_weights
            : app(AcademicSettings::class)->default_grade_weights;

        return [
            'attendance' => (float) ($weights['attendance'] ?? 10),
            'assignment' => (float) ($weights['assignment'] ?? 20),
            'midterm' => (float) ($weights['midterm'] ?? 30),
            'final' => (float) ($weights['final'] ?? 40),
        ];
    }

    /**
     * Build a human-readable schedule summary (e.g., Monday, 08:00 - 10:30).
     */
    public function getScheduleLabelAttribute(): string
    {
        if ($this->day_of_week === null || blank($this->start_time) || blank($this->end_time)) {
            return '-';
        }

        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        return sprintf('%s, %s - %s', $this->day_of_week->getLabel(), $start, $end);
    }

    /**
     * Get the academic period in which this class is offered.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the study program owning this class.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the course taught in this class.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the assigned canonical classroom (ref_classrooms).
     *
     * @return BelongsTo<RefClassroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'ref_classroom_id');
    }

    /**
     * Get lecturer teaching assignment pivot records for this class.
     *
     * @return HasMany<ClassLecturer, $this>
     */
    public function classLecturers(): HasMany
    {
        return $this->hasMany(ClassLecturer::class, 'course_class_id');
    }

    /**
     * Get lecturers assigned to teach this class.
     *
     * @return BelongsToMany<Lecturer, $this>
     */
    public function lecturers(): BelongsToMany
    {
        return $this->belongsToMany(
            Lecturer::class,
            'academic_class_lecturers',
            'course_class_id',
            'lecturer_id',
        )
            ->withoutUnitScope()
            ->withPivot(['is_primary', 'credit_allocation', 'planned_meetings', 'actual_meetings', 'feeder_id', 'feeder_synced_at'])
            ->withTimestamps();
    }

    /**
     * Get study plan items (enrolled students) for this class.
     *
     * @return HasMany<StudyPlanItem, $this>
     */
    public function studyPlanItems(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class, 'course_class_id');
    }

    /**
     * Get class meetings (BAP logs) recorded for this class.
     *
     * @return HasMany<ClassMeeting, $this>
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(ClassMeeting::class, 'course_class_id')->orderBy('meeting_number');
    }

    /**
     * Get EDOM course evaluation responses submitted for this class.
     *
     * @return HasMany<EvaluationResponse, $this>
     */
    public function evaluationResponses(): HasMany
    {
        return $this->hasMany(EvaluationResponse::class, 'course_class_id');
    }
}
