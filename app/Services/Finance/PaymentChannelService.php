<?php

namespace App\Services\Finance;

use App\Models\Finance\FinPaymentChannel;
use App\Models\Finance\FinPaymentMethod;
use App\Services\Gate\SystemSettingService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Service encapsulating payment method/channel queries, default switching enforcement,
 * and Midtrans pass-on admin fee calculation using SystemSettingService.
 */
class PaymentChannelService
{
    public function __construct(
        private readonly SystemSettingService $systemSettingService,
    ) {}

    /**
     * Return sorted Midtrans SNAP/Core API channel codes that are currently active.
     *
     * @return list<string>
     */
    public function getActiveMidtransChannelCodes(): array
    {
        return FinPaymentChannel::query()
            ->where('provider', FinPaymentChannel::PROVIDER_MIDTRANS)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('code')
            ->map(static fn (mixed $code): string => (string) $code)
            ->values()
            ->all();
    }

    /**
     * Return active internal (offline/bank/cashier/deposit) payment channels with their parent methods.
     *
     * @return Collection<int, FinPaymentChannel>
     */
    public function getActiveInternalChannels(): Collection
    {
        return FinPaymentChannel::query()
            ->with('paymentMethod')
            ->where('provider', FinPaymentChannel::PROVIDER_INTERNAL)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Mark the given payment method as default, ensuring at most one default method per provider.
     */
    public function setDefaultMethod(FinPaymentMethod $method): void
    {
        DB::transaction(static function () use ($method): void {
            FinPaymentMethod::query()
                ->where('provider', $method->provider)
                ->whereKeyNot($method->getKey())
                ->where('is_default', true)
                ->update(['is_default' => false]);

            if (! $method->is_default) {
                $method->forceFill(['is_default' => true])->save();
            }
        });
    }

    /**
     * Mark the given payment channel as default, ensuring at most one default channel per provider.
     */
    public function setDefaultChannel(FinPaymentChannel $channel): void
    {
        DB::transaction(static function () use ($channel): void {
            FinPaymentChannel::query()
                ->where('provider', $channel->provider)
                ->whereKeyNot($channel->getKey())
                ->where('is_default', true)
                ->update(['is_default' => false]);

            if (! $channel->is_default) {
                $channel->forceFill(['is_default' => true])->save();
            }
        });
    }

    /**
     * Calculate the effective admin fee for a payment channel and base invoice amount.
     * Respects SystemSettingService::get('midtrans_pass_on_fee') for Midtrans channels.
     */
    public function calculateAdminFee(FinPaymentChannel $channel, float $baseAmount): float
    {
        if ($baseAmount <= 0.0) {
            return 0.0;
        }

        if ($channel->provider === FinPaymentChannel::PROVIDER_MIDTRANS && ! $this->isMidtransPassOnFeeEnabled()) {
            return 0.0;
        }

        $feeValue = (float) ($channel->admin_fee_value ?? 0.0);

        if ($feeValue <= 0.0) {
            return 0.0;
        }

        if ($channel->admin_fee_type === FinPaymentChannel::ADMIN_FEE_PERCENT) {
            return round($baseAmount * ($feeValue / 100), 2);
        }

        return round($feeValue, 2);
    }

    /**
     * Determine whether Midtrans is configured for Production mode in system_settings.
     */
    public function isMidtransProduction(): bool
    {
        return $this->parseBooleanSetting($this->systemSettingService->get('midtrans_is_production', '0'));
    }

    /**
     * Determine whether Midtrans pass-on fee is enabled in system_settings.
     */
    public function isMidtransPassOnFeeEnabled(): bool
    {
        return $this->parseBooleanSetting($this->systemSettingService->get('midtrans_pass_on_fee', '0'));
    }

    /**
     * Determine whether core Midtrans API keys are populated in system_settings.
     */
    public function isMidtransConfigured(): bool
    {
        return filled($this->systemSettingService->get('midtrans_client_key'))
            && filled($this->systemSettingService->get('midtrans_server_key'));
    }

    /**
     * Normalize boolean values retrieved from system_settings.
     */
    private function parseBooleanSetting(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'ya'], true);
    }
}
