<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Individual enrolled course class within a student's Study Plan (KRS), storing component scores and final grades.
 */
class StudyPlanItem extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_study_plan_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_plan_id',
        'course_class_id',
        'course_id',
        'credits',
        'attendance_score',
        'assignment_score',
        'midterm_score',
        'final_score',
        'numeric_score',
        'grade_letter',
        'grade_point',
        'is_passing',
        'is_grade_locked',
        'grade_locked_at',
        'grade_locked_by',
        'feeder_id',
        'feeder_synced_at',
        'feeder_enrollment_synced_at',
        'feeder_grade_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'attendance_score' => 'decimal:2',
            'assignment_score' => 'decimal:2',
            'midterm_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'numeric_score' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_passing' => 'boolean',
            'is_grade_locked' => 'boolean',
            'grade_locked_at' => 'datetime',
            'feeder_synced_at' => 'datetime',
            'feeder_enrollment_synced_at' => 'datetime',
            'feeder_grade_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for grade and enrollment mutations.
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
     * Get the parent study plan header.
     *
     * @return BelongsTo<StudyPlan, $this>
     */
    public function studyPlan(): BelongsTo
    {
        return $this->belongsTo(StudyPlan::class, 'study_plan_id');
    }

    /**
     * Get the enrolled course class.
     *
     * @return BelongsTo<CourseClass, $this>
     */
    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class, 'course_class_id')->withoutUnitScope();
    }

    /**
     * Get the enrolled course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the user who finalized and locked the grade.
     *
     * @return BelongsTo<User, $this>
     */
    public function gradeLocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grade_locked_by');
    }
}
