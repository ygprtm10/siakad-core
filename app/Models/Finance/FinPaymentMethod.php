<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference for payment switching methods (Pengaturan Metode Pembayaran / ms_switchingbank).
 */
class FinPaymentMethod extends Model
{
    use LogsActivity;

    public const PROVIDER_MIDTRANS = 'midtrans';

    public const PROVIDER_INTERNAL = 'internal';

    public const TYPE_ONLINE = 'ONLINE';

    public const TYPE_OFFLINE = 'OFFLINE';

    public const TYPE_H2H = 'H2H';

    public const TYPE_DEPOSIT = 'DEPOSIT';

    /**
     * The table associated with the model.
     */
    protected $table = 'fin_payment_methods';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'provider',
        'method_type',
        'is_default',
        'is_active',
        'is_system',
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
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for payment methods.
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
     * Get localized payment method type options.
     *
     * @return array<string, string>
     */
    public static function methodTypeOptions(): array
    {
        return [
            self::TYPE_ONLINE => __('finance.payment_references.method_types.ONLINE'),
            self::TYPE_OFFLINE => __('finance.payment_references.method_types.OFFLINE'),
            self::TYPE_H2H => __('finance.payment_references.method_types.H2H'),
            self::TYPE_DEPOSIT => __('finance.payment_references.method_types.DEPOSIT'),
        ];
    }

    /**
     * Get ordered select options for payment methods, optionally filtered by provider.
     *
     * @return array<int, string>
     */
    public static function selectOptions(?string $provider = null): array
    {
        return static::query()
            ->when(
                filled($provider),
                static fn ($query) => $query->where('provider', $provider),
            )
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (self $method): array => [
                $method->getKey() => sprintf('%s - %s', $method->code, $method->name),
            ])
            ->all();
    }

    /**
     * Get the payment channels belonging to this payment method.
     *
     * @return HasMany<FinPaymentChannel, $this>
     */
    public function channels(): HasMany
    {
        return $this->hasMany(FinPaymentChannel::class, 'fin_payment_method_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
