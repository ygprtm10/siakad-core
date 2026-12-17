<?php

namespace Database\Seeders;

use App\Models\Finance\FinPaymentChannel;
use App\Models\Finance\FinPaymentMethod;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SIM Keuangan payment reference data:
 * switching/payment methods (Midtrans + Internal) and selectable payment channels.
 */
class PaymentReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $methods = $this->seedPaymentMethods();
        $this->seedPaymentChannels($methods);
    }

    /**
     * Seed core Midtrans and Internal switching payment methods.
     *
     * @return array<string, FinPaymentMethod>
     */
    private function seedPaymentMethods(): array
    {
        $rows = [
            [
                'code' => 'MIDTRANS',
                'name' => 'Midtrans Payment Gateway',
                'provider' => FinPaymentMethod::PROVIDER_MIDTRANS,
                'method_type' => FinPaymentMethod::TYPE_ONLINE,
                'is_default' => true,
                'is_active' => true,
                'is_system' => true,
                'sort_order' => 1,
            ],
            [
                'code' => '01',
                'name' => 'Bank Mandiri',
                'provider' => FinPaymentMethod::PROVIDER_INTERNAL,
                'method_type' => FinPaymentMethod::TYPE_OFFLINE,
                'is_default' => false,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 2,
            ],
            [
                'code' => '02',
                'name' => 'Kasir Fakultas',
                'provider' => FinPaymentMethod::PROVIDER_INTERNAL,
                'method_type' => FinPaymentMethod::TYPE_OFFLINE,
                'is_default' => false,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 3,
            ],
            [
                'code' => '03',
                'name' => 'Kasir Bank',
                'provider' => FinPaymentMethod::PROVIDER_INTERNAL,
                'method_type' => FinPaymentMethod::TYPE_OFFLINE,
                'is_default' => false,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 4,
            ],
            [
                'code' => '04',
                'name' => 'Host to Host',
                'provider' => FinPaymentMethod::PROVIDER_INTERNAL,
                'method_type' => FinPaymentMethod::TYPE_H2H,
                'is_default' => false,
                'is_active' => true,
                'is_system' => true,
                'sort_order' => 5,
            ],
            [
                'code' => '06',
                'name' => 'Deposit',
                'provider' => FinPaymentMethod::PROVIDER_INTERNAL,
                'method_type' => FinPaymentMethod::TYPE_DEPOSIT,
                'is_default' => false,
                'is_active' => true,
                'is_system' => true,
                'sort_order' => 6,
            ],
        ];

        $seeded = [];

        foreach ($rows as $row) {
            $seeded[$row['code']] = FinPaymentMethod::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'provider' => $row['provider'],
                    'method_type' => $row['method_type'],
                    'is_default' => $row['is_default'],
                    'is_active' => $row['is_active'],
                    'is_system' => $row['is_system'],
                    'sort_order' => $row['sort_order'],
                ],
            );
        }

        return $seeded;
    }

    /**
     * Seed Midtrans SNAP/Core API channels and baseline internal cashier channel.
     *
     * @param  array<string, FinPaymentMethod>  $methods
     */
    private function seedPaymentChannels(array $methods): void
    {
        $midtransMethod = $methods['MIDTRANS'];
        $cashierBankMethod = $methods['03'];

        $midtransChannels = [
            ['code' => 'qris', 'name' => 'QRIS', 'category' => FinPaymentChannel::CATEGORY_QRIS, 'active' => true, 'sort_order' => 1],
            ['code' => 'gopay', 'name' => 'GoPay', 'category' => FinPaymentChannel::CATEGORY_EWALLET, 'active' => true, 'sort_order' => 2],
            ['code' => 'shopeepay', 'name' => 'ShopeePay', 'category' => FinPaymentChannel::CATEGORY_EWALLET, 'active' => true, 'sort_order' => 3],
            ['code' => 'bca_va', 'name' => 'BCA Virtual Account', 'category' => FinPaymentChannel::CATEGORY_VA, 'active' => true, 'sort_order' => 4],
            ['code' => 'bni_va', 'name' => 'BNI Virtual Account', 'category' => FinPaymentChannel::CATEGORY_VA, 'active' => true, 'sort_order' => 5],
            ['code' => 'bri_va', 'name' => 'BRI Virtual Account', 'category' => FinPaymentChannel::CATEGORY_VA, 'active' => true, 'sort_order' => 6],
            ['code' => 'echannel', 'name' => 'Mandiri Bill Payment', 'category' => FinPaymentChannel::CATEGORY_VA, 'active' => true, 'sort_order' => 7],
            ['code' => 'permata_va', 'name' => 'Permata Virtual Account', 'category' => FinPaymentChannel::CATEGORY_VA, 'active' => true, 'sort_order' => 8],
            ['code' => 'indomaret', 'name' => 'Indomaret', 'category' => FinPaymentChannel::CATEGORY_RETAIL, 'active' => false, 'sort_order' => 9],
            ['code' => 'alfamart', 'name' => 'Alfamart', 'category' => FinPaymentChannel::CATEGORY_RETAIL, 'active' => false, 'sort_order' => 10],
            ['code' => 'credit_card', 'name' => 'Kartu Kredit / Debit Online', 'category' => FinPaymentChannel::CATEGORY_CARD, 'active' => false, 'sort_order' => 11],
        ];

        foreach ($midtransChannels as $channel) {
            FinPaymentChannel::query()->updateOrCreate(
                ['code' => $channel['code']],
                [
                    'fin_payment_method_id' => $midtransMethod->getKey(),
                    'name' => $channel['name'],
                    'provider' => FinPaymentChannel::PROVIDER_MIDTRANS,
                    'channel_category' => $channel['category'],
                    'admin_fee_type' => FinPaymentChannel::ADMIN_FEE_FIXED,
                    'admin_fee_value' => 0.00,
                    'is_default' => false,
                    'is_active' => $channel['active'],
                    'sort_order' => $channel['sort_order'],
                ],
            );
        }

        FinPaymentChannel::query()->updateOrCreate(
            ['code' => 'bsi_cashier'],
            [
                'fin_payment_method_id' => $cashierBankMethod->getKey(),
                'name' => 'Bank BSI',
                'provider' => FinPaymentChannel::PROVIDER_INTERNAL,
                'channel_category' => FinPaymentChannel::CATEGORY_BANK_TRANSFER,
                'admin_fee_type' => FinPaymentChannel::ADMIN_FEE_FIXED,
                'admin_fee_value' => 0.00,
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );
    }
}
