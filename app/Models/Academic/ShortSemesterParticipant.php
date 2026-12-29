<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student-level participation and KRS/payment/AKM summary for a Short Semester Period
 * (Generate Peserta Kelas Semester Pendek / list-pesertapendek).
 */
class ShortSemesterParticipant extends Model
{
    use LogsActivity;

    public const SEMESTER_NOT_CREATED = 'not_created';

    public const SEMESTER_ACTIVE = 'active';

    public const SEMESTER_INACTIVE = 'inactive';

    public const PAYMENT_NO_BILL = 'no_bill';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const KRS_NOT_FILLED = 'not_filled';

    public const KRS_SUBMITTED = 'submitted';

    public const KRS_NEEDS_VALIDATION = 'needs_validation';

    public const KRS_APPROVED = 'approved';

    protected $table = 'short_semester_participants';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'offered_credits' => 0,
        'submitted_krs_credits' => 0,
        'semester_status' => self::SEMESTER_NOT_CREATED,
        'payment_status' => self::PAYMENT_NO_BILL,
        'krs_status' => self::KRS_NOT_FILLED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'short_semester_period_id',
        'student_id',
        'offered_credits',
        'submitted_krs_credits',
        'semester_status',
        'payment_status',
        'krs_status',
        'krs_approved_at',
        'krs_approved_by',
        'generated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'short_semester_period_id' => 'integer',
            'student_id' => 'integer',
            'offered_credits' => 'integer',
            'submitted_krs_credits' => 'integer',
            'krs_approved_at' => 'datetime',
            'krs_approved_by' => 'integer',
            'generated_at' => 'datetime',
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
     * @return BelongsTo<ShortSemesterPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(ShortSemesterPeriod::class, 'short_semester_period_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'krs_approved_by');
    }
}
