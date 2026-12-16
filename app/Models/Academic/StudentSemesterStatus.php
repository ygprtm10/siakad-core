<?php

namespace App\Models\Academic;

use App\Enums\StudentStatusCode;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-semester student status and academic performance snapshot (SEVIMA ak_perwalian / list_semester).
 */
class StudentSemesterStatus extends Model
{
    use LogsActivity;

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
        'semester_credits' => 0,
        'ips' => 0.00,
        'attempted_credits' => 0,
        'total_credits' => 0,
        'passed_credits' => 0,
        'total_ipk' => 0.00,
        'passed_ipk' => 0.00,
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
        'status_code',
        'academic_advisor_id',
        'semester_credits',
        'ips',
        'attempted_credits',
        'total_credits',
        'passed_credits',
        'total_ipk',
        'passed_ipk',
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
            'status_code' => StudentStatusCode::class,
            'semester_credits' => 'integer',
            'ips' => 'decimal:2',
            'attempted_credits' => 'integer',
            'total_credits' => 'integer',
            'passed_credits' => 'integer',
            'total_ipk' => 'decimal:2',
            'passed_ipk' => 'decimal:2',
            'sk_date' => 'date',
        ];
    }

    /**
     * Default academic advisor user and advisor note automatically when creating a semester status row.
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
}
