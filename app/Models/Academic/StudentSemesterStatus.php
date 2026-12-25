<?php

namespace App\Models\Academic;

use App\Enums\StudentStatusCode;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-semester student status and academic performance snapshot (SEVIMA ak_perwalian / list_semester).
 */
class StudentSemesterStatus extends Model
{
    use LogsActivity;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_LEAVE = 'leave';

    public const STATUS_DOUBLE_DEGREE = 'double_degree';

    public const STATUS_IMPACTFUL_CAMPUS = 'impactful_campus';

    public const STATUS_DROPOUT = 'dropout';

    public const STATUS_WITHDRAWN = 'withdrawn';

    public const STATUS_GRADUATED = 'graduated';

    public const KRS_NOT_SUBMITTED = 'not_submitted';

    public const KRS_PENDING = 'pending';

    public const KRS_APPROVED = 'approved';

    /**
     * The table associated with the model.
     */
    protected $table = 'student_semester_statuses';

    /**
     * Default attribute values aligned with SEVIMA per-semester status defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'semester_number' => 1,
        'status_code' => 'A',
        'status' => self::STATUS_ACTIVE,
        'krs_status' => self::KRS_NOT_SUBMITTED,
        'is_krs_submitted' => false,
        'is_krs_approved' => false,
        'is_taking_thesis' => false,
        'semester_credits' => 0,
        'ips' => 0.00,
        'ipk' => 0.00,
        'attempted_credits' => 0,
        'total_credits' => 0,
        'passed_credits' => 0,
        'max_credit_limit' => 24,
        'total_ipk' => 0.00,
        'passed_ipk' => 0.00,
        'is_akm_mismatched' => false,
        'is_exceeding_study_limit' => false,
        'is_held_academic' => false,
        'is_held_finance' => false,
        'is_held_library' => false,
        'is_held_student_affairs' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'ref_academic_period_id',
        'semester_number',
        'semester_package',
        'status_code',
        'status',
        'krs_status',
        'is_krs_submitted',
        'is_krs_approved',
        'is_taking_thesis',
        'academic_advisor_id',
        'advisor_employee_id',
        'advisor_sk_number',
        'advisor_sk_date',
        'student_activity_points',
        'semester_credits',
        'ips',
        'ipk',
        'attempted_credits',
        'total_credits',
        'passed_credits',
        'max_credit_limit',
        'total_ipk',
        'passed_ipk',
        'is_akm_mismatched',
        'is_exceeding_study_limit',
        'is_held_academic',
        'is_held_finance',
        'is_held_library',
        'is_held_student_affairs',
        'sk_number',
        'sk_date',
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
            'semester_number' => 'integer',
            'semester_package' => 'integer',
            'status_code' => StudentStatusCode::class,
            'is_krs_submitted' => 'boolean',
            'is_krs_approved' => 'boolean',
            'is_taking_thesis' => 'boolean',
            'advisor_sk_date' => 'date',
            'student_activity_points' => 'decimal:2',
            'semester_credits' => 'integer',
            'ips' => 'decimal:2',
            'ipk' => 'decimal:2',
            'attempted_credits' => 'integer',
            'total_credits' => 'integer',
            'passed_credits' => 'integer',
            'max_credit_limit' => 'integer',
            'total_ipk' => 'decimal:2',
            'passed_ipk' => 'decimal:2',
            'is_akm_mismatched' => 'boolean',
            'is_exceeding_study_limit' => 'boolean',
            'is_held_academic' => 'boolean',
            'is_held_finance' => 'boolean',
            'is_held_library' => 'boolean',
            'is_held_student_affairs' => 'boolean',
            'sk_date' => 'date',
        ];
    }

    /**
     * Map canonical AKM status slug to its SEVIMA StudentStatusCode enum value.
     */
    public static function statusSlugToCode(string $status): StudentStatusCode
    {
        return match ($status) {
            self::STATUS_ACTIVE => StudentStatusCode::Active,
            self::STATUS_LEAVE => StudentStatusCode::Leave,
            self::STATUS_DOUBLE_DEGREE => StudentStatusCode::DoubleDegree,
            self::STATUS_IMPACTFUL_CAMPUS => StudentStatusCode::KampusMerdeka,
            self::STATUS_DROPOUT => StudentStatusCode::DroppedOut,
            self::STATUS_WITHDRAWN => StudentStatusCode::Withdrawn,
            self::STATUS_GRADUATED => StudentStatusCode::Graduated,
            default => StudentStatusCode::Inactive,
        };
    }

    /**
     * Map SEVIMA StudentStatusCode to its canonical AKM status slug.
     */
    public static function statusCodeToSlug(StudentStatusCode|string|null $statusCode): string
    {
        $code = $statusCode instanceof StudentStatusCode
            ? $statusCode->value
            : (string) $statusCode;

        return match ($code) {
            StudentStatusCode::Active->value,
            StudentStatusCode::AwaitingCompetencyExam->value => self::STATUS_ACTIVE,
            StudentStatusCode::Leave->value => self::STATUS_LEAVE,
            StudentStatusCode::DoubleDegree->value => self::STATUS_DOUBLE_DEGREE,
            StudentStatusCode::KampusMerdeka->value => self::STATUS_IMPACTFUL_CAMPUS,
            StudentStatusCode::DroppedOut->value,
            StudentStatusCode::Discontinued->value => self::STATUS_DROPOUT,
            StudentStatusCode::Withdrawn->value,
            StudentStatusCode::Missing->value,
            StudentStatusCode::Deceased->value,
            StudentStatusCode::InternalTransfer->value,
            StudentStatusCode::TransferStudent->value,
            StudentStatusCode::Transferred->value,
            StudentStatusCode::InstitutionalTransfer->value => self::STATUS_WITHDRAWN,
            StudentStatusCode::Graduated->value => self::STATUS_GRADUATED,
            default => self::STATUS_INACTIVE,
        };
    }

    /**
     * Default academic advisor user, advisor note, and keep AKM status/IPK attributes synchronized.
     */
    protected static function booted(): void
    {
        static::creating(static function (self $status): void {
            if ($status->student_id === null) {
                return;
            }

            $student = $status->relationLoaded('student')
                ? $status->student
                : Student::query()->withoutUnitScope()->with('advisorLecturer')->find($status->student_id);

            if (! $student instanceof Student) {
                return;
            }

            if ($status->advisor_employee_id === null) {
                $defaultEmployeeId = $student->academic_advisor_id ?: $student->advisor_lecturer_id;

                if ($defaultEmployeeId !== null) {
                    $status->advisor_employee_id = (int) $defaultEmployeeId;
                }
            }

            if ($status->academic_advisor_id === null && $student->advisorLecturer?->user_id !== null) {
                $status->academic_advisor_id = $student->advisorLecturer->user_id;
            }

            if (blank($status->notes)) {
                $advisorName = $student->advisorLecturer?->display_name
                    ?: ($status->academic_advisor_id !== null ? User::query()->whereKey($status->academic_advisor_id)->value('name') : null);

                if (filled($advisorName)) {
                    $status->notes = (string) $advisorName;
                }
            }
        });

        static::saving(static function (self $record): void {
            if ($record->isDirty('status') && filled($record->status) && ! $record->isDirty('status_code')) {
                $record->status_code = self::statusSlugToCode((string) $record->status);
            } elseif ($record->isDirty('status_code') && $record->status_code !== null && ! $record->isDirty('status')) {
                $record->status = self::statusCodeToSlug($record->status_code);
            } elseif (blank($record->status) && $record->status_code !== null) {
                $record->status = self::statusCodeToSlug($record->status_code);
            } elseif ($record->status_code === null && filled($record->status)) {
                $record->status_code = self::statusSlugToCode((string) $record->status);
            }

            if ($record->isDirty('ipk') && ! $record->isDirty('total_ipk')) {
                $record->total_ipk = $record->ipk;
            } elseif ($record->isDirty('total_ipk') && ! $record->isDirty('ipk')) {
                $record->ipk = $record->total_ipk;
            }

            // Keep advisor_sk_number <-> sk_number and advisor_sk_date <-> sk_date synchronized
            if ($record->isDirty('advisor_sk_number') && ! $record->isDirty('sk_number')) {
                $record->sk_number = $record->advisor_sk_number;
            } elseif ($record->isDirty('sk_number') && ! $record->isDirty('advisor_sk_number')) {
                $record->advisor_sk_number = $record->sk_number;
            } elseif (blank($record->advisor_sk_number) && filled($record->sk_number)) {
                $record->advisor_sk_number = $record->sk_number;
            } elseif (blank($record->sk_number) && filled($record->advisor_sk_number)) {
                $record->sk_number = $record->advisor_sk_number;
            }

            if ($record->isDirty('advisor_sk_date') && ! $record->isDirty('sk_date')) {
                $record->sk_date = $record->advisor_sk_date;
            } elseif ($record->isDirty('sk_date') && ! $record->isDirty('advisor_sk_date')) {
                $record->advisor_sk_date = $record->sk_date;
            } elseif ($record->advisor_sk_date === null && $record->sk_date !== null) {
                $record->advisor_sk_date = $record->sk_date;
            } elseif ($record->sk_date === null && $record->advisor_sk_date !== null) {
                $record->sk_date = $record->advisor_sk_date;
            }

            // Keep semester_package aligned with semester_number when omitted
            if ($record->semester_package === null && $record->semester_number !== null) {
                $record->semester_package = (int) $record->semester_number;
            } elseif ($record->semester_number === null && $record->semester_package !== null) {
                $record->semester_number = (int) $record->semester_package;
            }

            // Keep advisor_employee_id -> academic_advisor_id (users FK) synchronized
            if ($record->isDirty('advisor_employee_id')) {
                if ($record->advisor_employee_id !== null) {
                    $employee = Employee::query()->withoutUnitScope()->find($record->advisor_employee_id);
                    $record->academic_advisor_id = $employee?->user_id;

                    if (blank($record->notes) && $employee instanceof Employee) {
                        $record->notes = $employee->full_name_with_titles;
                    }
                } else {
                    $record->academic_advisor_id = null;
                }
            }

            // Keep krs_status <-> (is_krs_submitted, is_krs_approved) synchronized bidirectionally
            $flagsDirty = $record->isDirty('is_krs_submitted') || $record->isDirty('is_krs_approved');
            if ($record->isDirty('krs_status') && ! $flagsDirty) {
                $record->is_krs_submitted = in_array((string) $record->krs_status, [self::KRS_PENDING, self::KRS_APPROVED], true);
                $record->is_krs_approved = (string) $record->krs_status === self::KRS_APPROVED;
            } elseif ($flagsDirty) {
                if ((bool) $record->is_krs_approved) {
                    $record->is_krs_submitted = true;
                    $record->krs_status = self::KRS_APPROVED;
                } elseif ((bool) $record->is_krs_submitted) {
                    $record->krs_status = self::KRS_PENDING;
                } else {
                    $record->krs_status = self::KRS_NOT_SUBMITTED;
                }
            }
        });
    }

    /**
     * Configure activity logging options for student semester status mutations.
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
     * Get the student owning this semester status record.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the academic period for this semester status record.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the academic advisor user account linked to this semester record.
     *
     * @return BelongsTo<User, $this>
     */
    public function academicAdvisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'academic_advisor_id');
    }

    /**
     * Get the academic advisor employee (academic_lecturers) assigned for this period.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function advisorEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'advisor_employee_id')->withoutUnitScope();
    }

    /**
     * Get consultation notes recorded for this student semester status.
     *
     * @return HasMany<StudentConsultationNote, $this>
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(StudentConsultationNote::class, 'student_semester_status_id')
            ->orderBy('consultation_date')
            ->orderBy('id');
    }
}
