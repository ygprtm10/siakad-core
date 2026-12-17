<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference for selectable payment channels & child banks (Channel Pembayaran / ms_channel).
 */
class FinPaymentChannel extends Model
{
    use LogsActivity;

    public const PROVIDER_MIDTRANS = 'midtrans';

    public const PROVIDER_INTERNAL = 'internal';

    public const CATEGORY_QRIS = 'qris';

    public const CATEGORY_EWALLET = 'ewallet';

    public const CATEGORY_VA = 'va';

    public const CATEGORY_RETAIL = 'retail';

    public const CATEGORY_CARD = 'card';

    public const CATEGORY_BANK_TRANSFER = 'bank_transfer';

    public const CATEGORY_CASHIER = 'cashier';

    public const CATEGORY_DEPOSIT = 'deposit';

    public const ADMIN_FEE_FIXED = 'fixed';

    public const ADMIN_FEE_PERCENT = 'percent';

    /**
     * The table associated with the model.
     */
    protected $table = 'fin_payment_channels';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'fin_payment_method_id',
        'code',
        'name',
        'provider',
        'channel_category',
        'logo_path',
        'account_number',
        'account_holder',
        'instructions',
        'admin_fee_type',
        'admin_fee_value',
        'min_amount',
        'max_amount',
        'is_default',
        'is_active',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'admin_fee_value' => 'decimal:2',
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for payment channels.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('finance')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get localized provider options.
     *
     * @return array<string, string>
     */
    public static function providerOptions(): array
    {
        return [
            self::PROVIDER_MIDTRANS => __('finance.payment_references.providers.midtrans'),
            self::PROVIDER_INTERNAL => __('finance.payment_references.providers.internal'),
        ];
    }

    /**
     * Get localized channel category options.
     *
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_QRIS => __('finance.payment_references.categories.qris'),
            self::CATEGORY_EWALLET => __('finance.payment_references.categories.ewallet'),
            self::CATEGORY_VA => __('finance.payment_references.categories.va'),
            self::CATEGORY_RETAIL => __('finance.payment_references.categories.retail'),
            self::CATEGORY_CARD => __('finance.payment_references.categories.card'),
            self::CATEGORY_BANK_TRANSFER => __('finance.payment_references.categories.bank_transfer'),
            self::CATEGORY_CASHIER => __('finance.payment_references.categories.cashier'),
            self::CATEGORY_DEPOSIT => __('finance.payment_references.categories.deposit'),
        ];
    }

    /**
     * Get localized admin fee type options.
     *
     * @return array<string, string>
     */
    public static function adminFeeTypeOptions(): array
    {
        return [
            self::ADMIN_FEE_FIXED => __('finance.payment_references.admin_fee_types.fixed'),
            self::ADMIN_FEE_PERCENT => __('finance.payment_references.admin_fee_types.percent'),
        ];
    }

    /**
     * Format the configured admin fee for human-readable table display.
     */
    public function formatAdminFeeLabel(): string
    {
        $value = (float) ($this->admin_fee_value ?? 0);

        if ($this->admin_fee_type === self::ADMIN_FEE_PERCENT) {
            $formatted = rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');

            return $formatted.'%';
        }

        return 'Rp '.number_format($value, 0, ',', '.');
    }

    /**
     * Get the parent payment method for this channel.
     *
     * @return BelongsTo<FinPaymentMethod, $this>
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(FinPaymentMethod::class, 'fin_payment_method_id');
    }
}
