<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Ordered account eligibility rule with an optional discount cap.
 */
class FinDiscountRule extends Model
{
    use LogsActivity;

    protected $fillable = ['fin_discount_id', 'sort_order', 'fin_transaction_account_id', 'max_nominal'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'max_nominal' => 'decimal:2'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('finance')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(FinDiscount::class, 'fin_discount_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinTransactionAccount::class, 'fin_transaction_account_id');
    }
}
