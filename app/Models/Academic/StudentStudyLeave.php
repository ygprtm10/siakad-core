<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student study leave / withdrawal / transfer request record powering
 * SIM Akademik Portal > Mahasiswa > Berhenti Studi.
 */
class StudentStudyLeave extends Model
{
    use LogsActivity;

    public const REQUESTED_LEAVE = 'leave';

    public const REQUESTED_WITHDRAWN = 'withdrawn';

    public const REQUESTED_TRANSFER = 'transfer';

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const APPROVAL_CANCELLED = 'cancelled';

    protected $table = 'student_study_leaves';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'approval_status' => self::APPROVAL_PENDING,
        'is_cancelled' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'ref_academic_period_id',
        'requested_status',
        'current_academic_status',
        'requested_at',
        'reason',
        'attachment_path',
        'approval_status',
        'is_cancelled',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'requested_at' => 'date',
            'is_cancelled' => 'boolean',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
