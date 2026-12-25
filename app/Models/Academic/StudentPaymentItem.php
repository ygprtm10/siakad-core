<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Individual paid bill line item printed on Kwitansi Pembayaran.
 */
class StudentPaymentItem extends Model
{
    use LogsActivity;

    protected $table = 'student_payment_items';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'installment_number' => 1,
        'fine_amount' => 0.00,
        'discount_amount' => 0.00,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_payment_id',
        'student_bill_id',
        'bill_code',
        'bill_type_label',
        'installment_number',
        'bill_month',
        'amount',
        'fine_amount',
        'discount_amount',
        'paid_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_payment_id' => 'integer',
            'student_bill_id' => 'integer',
            'installment_number' => 'integer',
            'amount' => 'decimal:2',
            'fine_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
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
     * @return BelongsTo<StudentPayment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(StudentPayment::class, 'student_payment_id');
    }

    /**
     * @return BelongsTo<StudentBill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(StudentBill::class, 'student_bill_id');
    }
}
