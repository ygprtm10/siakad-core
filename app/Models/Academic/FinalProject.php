<?php

namespace App\Models\Academic;

use App\Enums\FinalProjectStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Compact student thesis / final project record covering proposal, supervisor/examiner plotting, and defense grade.
 */
class FinalProject extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_final_projects';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'academic_period_id',
        'title',
        'abstract',
        'first_supervisor_id',
        'second_supervisor_id',
        'first_examiner_id',
        'second_examiner_id',
        'defense_date',
        'final_score',
        'grade_letter',
        'grade_point',
        'is_passing',
        'status',
        'approved_by',
        'approved_at',
        'rejection_note',
        'feeder_activity_id',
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
            'defense_date' => 'date',
            'final_score' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_passing' => 'boolean',
            'status' => FinalProjectStatus::class,
            'approved_at' => 'datetime',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for thesis / final project records.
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
     * Get the student owning this thesis / final project.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the academic period when this thesis was registered.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the primary supervisor assigned to this thesis.
     *
     * @return BelongsTo<Lecturer, $this>
     */
    public function firstSupervisor(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'first_supervisor_id')->withoutUnitScope();
    }

    /**
     * Get the secondary supervisor assigned to this thesis.
     *
     * @return BelongsTo<Lecturer, $this>
     */
    public function secondSupervisor(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'second_supervisor_id')->withoutUnitScope();
    }

    /**
     * Get the primary defense examiner assigned to this thesis.
     *
     * @return BelongsTo<Lecturer, $this>
     */
    public function firstExaminer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'first_examiner_id')->withoutUnitScope();
    }

    /**
     * Get the secondary defense examiner assigned to this thesis.
     *
     * @return BelongsTo<Lecturer, $this>
     */
    public function secondExaminer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'second_examiner_id')->withoutUnitScope();
    }

    /**
     * Get the administrator user who approved or rejected the thesis proposal.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get all supervision session logs recorded for this thesis.
     *
     * @return HasMany<FinalProjectLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(FinalProjectLog::class, 'final_project_id')->orderByDesc('guidance_date');
    }

    /**
     * Check whether the given lecturer is assigned as a supervisor on this thesis.
     */
    public function isSupervisor(Lecturer $lecturer): bool
    {
        $lecturerId = (int) $lecturer->getKey();

        return (int) $this->first_supervisor_id === $lecturerId
            || (int) $this->second_supervisor_id === $lecturerId;
    }

    /**
     * Check whether the given lecturer is assigned as an examiner on this thesis.
     */
    public function isExaminer(Lecturer $lecturer): bool
    {
        $lecturerId = (int) $lecturer->getKey();

        return (int) $this->first_examiner_id === $lecturerId
            || (int) $this->second_examiner_id === $lecturerId;
    }

    /**
     * Check whether the given lecturer is assigned to this thesis in any supervisory or examiner role.
     */
    public function involvesLecturer(Lecturer $lecturer): bool
    {
        return $this->isSupervisor($lecturer) || $this->isExaminer($lecturer);
    }

    /**
     * Check whether this thesis has achieved a passing defense grade.
     */
    public function hasPassingDefense(): bool
    {
        return $this->status === FinalProjectStatus::Passed
            && (bool) $this->is_passing
            && $this->final_score !== null;
    }
}
