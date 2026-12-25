<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student billing line item for SIM Akademik Portal > Mahasiswa > Riwayat Keuangan
 * (Tagihan Belum Lunas and Tagihan Lunas).
 */
class StudentBill extends Model
{
    use LogsActivity;

    protected $table = 'student_bills';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'bill_group' => 'Kuliah',
        'installment_number' => 1,
        'amount' => 0.00,
        'fine_amount' => 0.00,
        'discount_amount' => 0.00,
        'paid_amount' => 0.00,
        'is_paid' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'ref_academic_period_id',
        'bill_code',
        'bill_month',
        'bill_type_code',
        'bill_type_name',
        'bill_group',
        'installment_number',
        'due_date',
        'amount',
        'fine_amount',
        'discount_amount',
        'paid_amount',
        'is_paid',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'installment_number' => 'integer',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'fine_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'is_paid' => 'boolean',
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
     * @return HasMany<StudentPaymentItem, $this>
     */
    public function paymentItems(): HasMany
    {
        return $this->hasMany(StudentPaymentItem::class, 'student_bill_id');
    }

    /**
     * Calculate remaining payable amount for this bill.
     */
    public function getRemainingAmountAttribute(): float
    {
        $gross = (float) $this->amount + (float) $this->fine_amount - (float) $this->discount_amount;

        return max(0.0, round($gross - (float) $this->paid_amount, 2));
    }
}
