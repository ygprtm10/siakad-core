<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Completed student payment transaction record powering Riwayat Keuangan > Pembayaran
 * and printable A4 Kwitansi Pembayaran (/academic/rep-kwitansi/{payment}).
 */
class StudentPayment extends Model
{
    use LogsActivity;

    protected $table = 'student_payments';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_online' => true,
        'admin_fee' => 0.00,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'ref_academic_period_id',
        'payment_code',
        'paid_at',
        'payment_method',
        'payment_channel',
        'is_online',
        'admin_fee',
        'amount',
        'operator_name',
        'student_virtual_account_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'paid_at' => 'datetime',
            'is_online' => 'boolean',
            'admin_fee' => 'decimal:2',
            'amount' => 'decimal:2',
            'student_virtual_account_id' => 'integer',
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
     * @return BelongsTo<StudentVirtualAccount, $this>
     */
    public function virtualAccount(): BelongsTo
    {
        return $this->belongsTo(StudentVirtualAccount::class, 'student_virtual_account_id');
    }

    /**
     * @return HasMany<StudentPaymentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(StudentPaymentItem::class, 'student_payment_id')->orderBy('id');
    }
}
