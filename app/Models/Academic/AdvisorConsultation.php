<?php

namespace App\Models\Academic;

use App\Enums\StudyPlanStatus;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Academic advisor consultation topic monitoring record
 * (SIM Akademik Portal > Konsultasi — SEVIMA list_konsultasi/1).
 *
 * Private messages are available only through the two participant portals.
 */
class AdvisorConsultation extends Model
{
    public const STATUS_NOT_STARTED = 'not_started';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    /**
     * The table associated with the model.
     */
    protected $table = 'advisor_consultations';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_krs_approved' => false,
        'status' => self::STATUS_NOT_STARTED,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'student_id',
        'student_nim',
        'student_name',
        'employee_id',
        'advisor_nip',
        'advisor_name',
        'topic',
        'last_post_at',
        'is_krs_approved',
        'status',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(AdvisorConsultationMessage::class)->orderBy('id');
    }

    public function scopeWithApproval(Builder $query): Builder
    {
        return $query->addSelect(['approved_plan_id' => StudyPlan::query()
            ->select('id')
            ->whereColumn('academic_study_plans.student_id', 'advisor_consultations.student_id')
            ->whereColumn('academic_study_plans.academic_period_id', 'advisor_consultations.ref_academic_period_id')
            ->where('status', StudyPlanStatus::Approved->value)
            ->limit(1)]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'student_id' => 'integer',
            'employee_id' => 'integer',
            'last_post_at' => 'datetime',
            'is_krs_approved' => 'boolean',
        ];
    }

    /**
     * Get the academic period associated with this consultation, if set.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the linked student record, bypassing unit scopes for display resolution.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the linked academic advisor (Employee / Lecturer), bypassing unit scopes for display resolution.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function advisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Return localized consultation status options.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_NOT_STARTED => __('academic.consultations.statuses.not_started'),
            self::STATUS_IN_PROGRESS => __('academic.consultations.statuses.in_progress'),
            self::STATUS_COMPLETED => __('academic.consultations.statuses.completed'),
        ];
    }

    /**
     * Map consultation status to a native Filament badge color.
     */
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_IN_PROGRESS => 'info',
            self::STATUS_COMPLETED => 'success',
            default => 'warning',
        };
    }

    /**
     * Resolve the student NIM preferring the linked student relation with fallback to student_nim.
     */
    public function getResolvedStudentNimAttribute(): string
    {
        $student = $this->student;

        if ($student instanceof Student && filled($student->nim)) {
            return (string) $student->nim;
        }

        return filled($this->student_nim) ? (string) $this->student_nim : '-';
    }

    /**
     * Resolve the student name preferring the linked student relation with fallback to student_name.
     */
    public function getResolvedStudentNameAttribute(): string
    {
        $student = $this->student;

        if ($student instanceof Student && filled($student->full_name)) {
            return (string) $student->full_name;
        }

        return filled($this->student_name) ? (string) $this->student_name : '-';
    }

    /**
     * Resolve the advisor NIP preferring the linked advisor relation with fallback to advisor_nip.
     */
    public function getResolvedAdvisorNipAttribute(): string
    {
        $advisor = $this->advisor;

        if ($advisor instanceof Employee && filled($advisor->nip)) {
            return (string) $advisor->nip;
        }

        return filled($this->advisor_nip) ? (string) $this->advisor_nip : '-';
    }

    /**
     * Resolve the advisor display name preferring full_name_with_titles with fallback to advisor_name.
     */
    public function getResolvedAdvisorNameAttribute(): string
    {
        $advisor = $this->advisor;

        if ($advisor instanceof Employee && filled($advisor->full_name_with_titles)) {
            return (string) $advisor->full_name_with_titles;
        }

        return filled($this->advisor_name) ? (string) $this->advisor_name : '-';
    }
}
