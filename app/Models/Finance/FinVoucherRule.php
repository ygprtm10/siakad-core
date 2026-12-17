<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinVoucherRule extends Model
{
    protected $fillable = [
        'fin_voucher_id',
        'fin_transaction_account_id',
        'max_nominal',
    ];

    protected function casts(): array
    {
        return [
            'max_nominal' => 'decimal:2',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(FinVoucher::class, 'fin_voucher_id');
    }

    public function transactionAccount(): BelongsTo
    {
        return $this->belongsTo(FinTransactionAccount::class, 'fin_transaction_account_id');
    }
}
