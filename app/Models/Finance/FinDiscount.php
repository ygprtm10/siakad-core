<?php

namespace App\Models\Finance;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Discount or scholarship reference with period and account restrictions.
 */
class FinDiscount extends Model
{
    use LogsActivity;

    public const MAX_AMOUNT = '999999999999.99';

    protected $fillable = [
        'name', 'discount_category', 'discount_type', 'calculation_method',
        'nominal_amount', 'percentage_value', 'budget_amount', 'start_period_id',
        'end_period_id', 'fin_partner_id', 'deducts_bill',
    ];

    protected function casts(): array
    {
        return [
            'nominal_amount' => 'decimal:2',
            'percentage_value' => 'decimal:2',
            'budget_amount' => 'decimal:2',
            'recipient_count' => 'integer',
            'realized_amount' => 'decimal:2',
            'deducts_bill' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $discount): void {
            if ($discount->calculation_method === 'P') {
                $discount->nominal_amount = 0;
            } else {
                $discount->percentage_value = 0;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('finance')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    public function startPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'start_period_id');
    }

    public function endPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'end_period_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(FinPartner::class, 'fin_partner_id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FinDiscountRule::class);
    }
}
