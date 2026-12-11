<?php

namespace App\Models\Finance;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Payment transaction record supporting Midtrans Snap, manual bank transfer, and fee waiver settlement.
 */
class Payment extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'finance_payments';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'invoice_id',
        'payment_method',
        'midtrans_order_id',
        'midtrans_snap_token',
        'midtrans_transaction_id',
        'midtrans_payment_type',
        'amount_paid',
        'admin_fee_paid',
        'proof_file_path',
        'status',
        'raw_webhook_payload',
        'verified_by',
        'verified_at',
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
            'payment_method' => PaymentMethod::class,
            'amount_paid' => 'decimal:2',
            'admin_fee_paid' => 'decimal:2',
            'status' => PaymentStatus::class,
            'raw_webhook_payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for payments.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('finance')
            ->logOnly([
                'invoice_id',
                'payment_method',
                'midtrans_order_id',
                'midtrans_transaction_id',
                'amount_paid',
                'admin_fee_paid',
                'status',
                'verified_by',
                'verified_at',
                'notes',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the invoice being settled by this payment.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /**
     * Get the administrator who verified this payment, if applicable.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
