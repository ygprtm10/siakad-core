<?php

namespace App\Models\Academic;

use App\Enums\StudyPlanStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student Study Plan (KRS) header for a specific academic period, governed by PA approval workflow.
 */
class StudyPlan extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_study_plans';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'academic_period_id',
        'max_credits_allowed',
        'total_credits',
        'status',
        'submitted_at',
        'approved_by',
        'approved_at',
        'rejection_note',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_credits_allowed' => 'integer',
            'total_credits' => 'integer',
            'status' => StudyPlanStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for study plans.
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
     * Determine whether the student can currently modify items in this study plan.
     */
    public function isEditableByStudent(): bool
    {
        return in_array($this->status, [StudyPlanStatus::Draft, StudyPlanStatus::Rejected], true);
    }

    /**
     * Get the student owning this study plan.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the academic period for this study plan.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the user (Academic Advisor or Admin) who approved this study plan.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the selected course class items within this study plan.
     *
     * @return HasMany<StudyPlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class, 'study_plan_id');
    }
}
