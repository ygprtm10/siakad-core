<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentPayment;
use App\Models\Academic\StudentPaymentItem;
use App\Models\Academic\StudentVirtualAccount;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Reusable business & view-model service powering SIM Akademik Portal > Mahasiswa > Riwayat Keuangan,
 * channel-locked Midtrans Snap Virtual Account generation, and printable A4 Kwitansi Pembayaran.
 *
 * All helper methods are public for cross-service & page reuse with zero @php in Blade.
 */
class StudentFinanceService
{
    public function __construct(
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Ordered payment channel catalog with Midtrans Snap enabled_payments channel-locking metadata.
     *
     * @return array<string, array{
     *     code: string,
     *     gateway: string,
     *     label: string,
     *     admin_fee: float,
     *     admin_fee_formatted: string,
     *     midtrans_enabled_payments: list<string>,
     *     badge_bg: string,
     *     badge_code: string,
     *     hint: string
     * }>
     */
    public function paymentChannelCatalog(): array
    {
        $channels = [
            'qris' => [
                'code' => 'qris',
                'gateway' => 'Midtrans',
                'label' => 'QRIS',
                'admin_fee' => 1500.00,
                'midtrans_enabled_payments' => ['qris'],
                'badge_bg' => '#0E4D82',
                'badge_code' => 'QRIS',
                'hint' => __('academic.student_finance.channels.qris_hint'),
            ],
            'btn_va' => [
                'code' => 'btn_va',
                'gateway' => 'Midtrans',
                'label' => 'Bank BTN',
                'admin_fee' => 5000.00,
                'midtrans_enabled_payments' => ['btn_va'],
                'badge_bg' => '#1D4ED8',
                'badge_code' => 'BTN',
                'hint' => __('academic.student_finance.channels.btn_va_hint'),
            ],
            'bsi_va' => [
                'code' => 'bsi_va',
                'gateway' => 'Midtrans',
                'label' => 'Bank BSI',
                'admin_fee' => 3500.00,
                'midtrans_enabled_payments' => ['bsi_va'],
                'badge_bg' => '#0F766E',
                'badge_code' => 'BSI',
                'hint' => __('academic.student_finance.channels.bsi_va_hint'),
            ],
            'shopeepay' => [
                'code' => 'shopeepay',
                'gateway' => 'Midtrans',
                'label' => 'ShopeePay',
                'admin_fee' => 4000.00,
                'midtrans_enabled_payments' => ['shopeepay'],
                'badge_bg' => '#EA580C',
                'badge_code' => 'SPay',
                'hint' => __('academic.student_finance.channels.shopeepay_hint'),
            ],
            'bca_va' => [
                'code' => 'bca_va',
                'gateway' => 'Midtrans',
                'label' => 'Bank BCA',
                'admin_fee' => 4000.00,
                'midtrans_enabled_payments' => ['bca_va'],
                'badge_bg' => '#1E3A8A',
                'badge_code' => 'BCA',
                'hint' => __('academic.student_finance.channels.bca_va_hint'),
            ],
        ];

        foreach ($channels as $code => $channel) {
            $channels[$code]['admin_fee_formatted'] = 'Rp '.$this->formatRupiah($channel['admin_fee']);
        }

        return $channels;
    }

    /**
     * Format currency using Indonesian thousand separators (e.g. "2.000.000").
     */
    public function formatRupiah(float|int|string|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 0, ',', '.');
    }

    /**
     * Build complete logic-free view payload for ManageStudentFinanceHistory
     * (Tab Tagihan & VA + Tab Pembayaran).
     *
     * @return array<string, mixed>
     */
    public function buildFinanceViewData(Student $student): array
    {
        $channels = $this->paymentChannelCatalog();

        if (! Schema::hasTable('student_bills')) {
            return [
                'active_vas' => [],
                'unpaid_bills' => [],
                'unpaid_totals' => $this->emptyUnpaidTotals(),
                'unpaid_bill_options' => [],
                'payments' => [],
                'payments_total' => ['admin_fee_formatted' => '0', 'amount_formatted' => '0'],
                'paid_bills' => [],
                'paid_totals' => $this->emptyPaidTotals(),
                'channels' => array_values($channels),
            ];
        }

        /** @var Collection<int, StudentVirtualAccount> $vaRows */
        $vaRows = Schema::hasTable('student_virtual_accounts')
            ? StudentVirtualAccount::query()
                ->where('student_id', $student->getKey())
                ->where('status', StudentVirtualAccount::STATUS_ACTIVE)
                ->orderByDesc('id')
                ->get()
            : collect();

        $activeVas = [];
        foreach ($vaRows as $va) {
            $activeVas[] = [
                'id' => (int) $va->getKey(),
                'va_code' => (string) $va->va_code,
                'payment_gateway' => (string) $va->payment_gateway,
                'payment_channel_code' => (string) $va->payment_channel_code,
                'payment_channel_label' => (string) $va->payment_channel_label,
                'method_display' => sprintf('%s - %s', $va->payment_gateway, $va->payment_channel_label),
                'expires_at_display' => $va->expires_at !== null
                    ? $va->expires_at->locale(app()->getLocale())->translatedFormat('d M Y H:i')
                    : '-',
                'amount_formatted' => $this->formatRupiah($va->amount),
                'admin_fee_formatted' => $this->formatRupiah($va->admin_fee),
                'total_amount_formatted' => $this->formatRupiah($va->total_amount),
                'snap_redirect_url' => $va->snap_redirect_url,
                'enabled_payments' => is_array($va->midtrans_enabled_payments) ? $va->midtrans_enabled_payments : [],
            ];
        }

        /** @var Collection<int, StudentBill> $unpaidBillModels */
        $unpaidBillModels = StudentBill::query()
            ->where('student_id', $student->getKey())
            ->where('is_paid', false)
            ->with('academicPeriod')
            ->orderBy('bill_code')
            ->orderBy('id')
            ->get();

        $unpaidBills = [];
        $unpaidBillOptions = [];
        $unpaidSumAmount = 0.0;
        $unpaidSumFine = 0.0;
        $unpaidSumDiscount = 0.0;
        $unpaidSumPaid = 0.0;
        $unpaidSumRemaining = 0.0;
        $unpaidNo = 1;

        foreach ($unpaidBillModels as $bill) {
            $amount = (float) $bill->amount;
            $fine = (float) $bill->fine_amount;
            $discount = (float) $bill->discount_amount;
            $paid = (float) $bill->paid_amount;
            $remaining = max(0.0, round($amount + $fine - $discount - $paid, 2));

            $unpaidSumAmount += $amount;
            $unpaidSumFine += $fine;
            $unpaidSumDiscount += $discount;
            $unpaidSumPaid += $paid;
            $unpaidSumRemaining += $remaining;

            $typeLabel = trim(sprintf('%s - %s', $bill->bill_type_code, $bill->bill_type_name));

            $unpaidBills[] = [
                'id' => (int) $bill->getKey(),
                'no' => $unpaidNo++,
                'bill_code' => (string) $bill->bill_code,
                'period_code' => (string) ($bill->academicPeriod?->code ?? '-'),
                'bill_month' => filled($bill->bill_month) ? (string) $bill->bill_month : '-',
                'bill_type_code' => (string) $bill->bill_type_code,
                'bill_type_name' => (string) $bill->bill_type_name,
                'bill_type_label' => $typeLabel,
                'bill_group' => (string) $bill->bill_group,
                'installment_number' => (int) $bill->installment_number,
                'due_date_display' => $bill->due_date !== null
                    ? $bill->due_date->locale(app()->getLocale())->translatedFormat('d M Y')
                    : '-',
                'amount' => $amount,
                'amount_formatted' => $this->formatRupiah($amount),
                'fine_formatted' => $this->formatRupiah($fine),
                'discount_formatted' => $this->formatRupiah($discount),
                'paid_formatted' => $this->formatRupiah($paid),
                'remaining' => $remaining,
                'remaining_formatted' => $this->formatRupiah($remaining),
            ];

            $unpaidBillOptions[(int) $bill->getKey()] = sprintf(
                '%s — %s (Rp %s)',
                $bill->bill_code,
                $typeLabel,
                $this->formatRupiah($remaining),
            );
        }

        /** @var Collection<int, StudentPayment> $paymentModels */
        $paymentModels = Schema::hasTable('student_payments')
            ? StudentPayment::query()
                ->where('student_id', $student->getKey())
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        $payments = [];
        $paymentSumAdmin = 0.0;
        $paymentSumAmount = 0.0;
        $paymentNo = 1;

        foreach ($paymentModels as $payment) {
            $adminFee = (float) $payment->admin_fee;
            $amount = (float) $payment->amount;
            $paymentSumAdmin += $adminFee;
            $paymentSumAmount += $amount;

            $payments[] = [
                'id' => (int) $payment->getKey(),
                'no' => $paymentNo++,
                'payment_code' => (string) $payment->payment_code,
                'paid_at_display' => $payment->paid_at !== null
                    ? $payment->paid_at->locale(app()->getLocale())->translatedFormat('d M Y H:i')
                    : '-',
                'payment_method' => (string) $payment->payment_method,
                'payment_channel' => (string) $payment->payment_channel,
                'is_online' => (bool) $payment->is_online,
                'admin_fee_formatted' => $this->formatRupiah($adminFee),
                'amount_formatted' => $this->formatRupiah($amount),
                'receipt_url' => route('academic.student-payments.receipt', ['payment' => $payment->getKey()]),
            ];
        }

        /** @var Collection<int, StudentBill> $paidBillModels */
        $paidBillModels = StudentBill::query()
            ->where('student_id', $student->getKey())
            ->where('is_paid', true)
            ->orderBy('bill_code')
            ->orderBy('id')
            ->get();

        $paidBills = [];
        $paidSumAmount = 0.0;
        $paidSumFine = 0.0;
        $paidSumDiscount = 0.0;
        $paidSumTotal = 0.0;
        $paidNo = 1;

        foreach ($paidBillModels as $bill) {
            $amount = (float) $bill->amount;
            $fine = (float) $bill->fine_amount;
            $discount = (float) $bill->discount_amount;
            $total = (float) $bill->paid_amount > 0
                ? (float) $bill->paid_amount
                : max(0.0, round($amount + $fine - $discount, 2));

            $paidSumAmount += $amount;
            $paidSumFine += $fine;
            $paidSumDiscount += $discount;
            $paidSumTotal += $total;

            $paidBills[] = [
                'id' => (int) $bill->getKey(),
                'no' => $paidNo++,
                'bill_code' => (string) $bill->bill_code,
                'bill_month' => filled($bill->bill_month) ? (string) $bill->bill_month : '-',
                'bill_type_label' => trim(sprintf('%s - %s', $bill->bill_type_code, $bill->bill_type_name)),
                'installment_number' => (int) $bill->installment_number,
                'amount_formatted' => $this->formatRupiah($amount),
                'fine_formatted' => $this->formatRupiah($fine),
                'discount_formatted' => $this->formatRupiah($discount),
                'total_formatted' => $this->formatRupiah($total),
            ];
        }

        return [
            'active_vas' => $activeVas,
            'unpaid_bills' => $unpaidBills,
            'unpaid_totals' => [
                'amount_formatted' => $this->formatRupiah($unpaidSumAmount),
                'fine_formatted' => $this->formatRupiah($unpaidSumFine),
                'discount_formatted' => $this->formatRupiah($unpaidSumDiscount),
                'paid_formatted' => $this->formatRupiah($unpaidSumPaid),
                'remaining_formatted' => $this->formatRupiah($unpaidSumRemaining),
            ],
            'unpaid_bill_options' => $unpaidBillOptions,
            'payments' => $payments,
            'payments_total' => [
                'admin_fee_formatted' => $this->formatRupiah($paymentSumAdmin),
                'amount_formatted' => $this->formatRupiah($paymentSumAmount),
            ],
            'paid_bills' => $paidBills,
            'paid_totals' => [
                'amount_formatted' => $this->formatRupiah($paidSumAmount),
                'fine_formatted' => $this->formatRupiah($paidSumFine),
                'discount_formatted' => $this->formatRupiah($paidSumDiscount),
                'total_formatted' => $this->formatRupiah($paidSumTotal),
            ],
            'channels' => array_values($channels),
        ];
    }

    /**
     * Generate a channel-locked Virtual Account / Midtrans Snap payment session
     * persisting midtrans_enabled_payments strictly to the selected channel.
     *
     * @param  array<int, int|string>  $billIds
     */
    public function generateVirtualAccount(
        Student $student,
        array $billIds,
        string $channelCode,
        ?int $userId,
    ): StudentVirtualAccount {
        $catalog = $this->paymentChannelCatalog();

        if (! array_key_exists($channelCode, $catalog)) {
            throw new InvalidArgumentException(__('academic.student_finance.errors.invalid_channel'));
        }

        $channel = $catalog[$channelCode];
        $cleanBillIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $billIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($cleanBillIds === []) {
            throw new InvalidArgumentException(__('academic.student_finance.errors.no_bills_selected'));
        }

        return DB::transaction(function () use ($student, $cleanBillIds, $channel, $userId): StudentVirtualAccount {
            /** @var Collection<int, StudentBill> $bills */
            $bills = StudentBill::query()
                ->where('student_id', $student->getKey())
                ->where('is_paid', false)
                ->whereIn('id', $cleanBillIds)
                ->lockForUpdate()
                ->get();

            if ($bills->isEmpty()) {
                throw new InvalidArgumentException(__('academic.student_finance.errors.no_bills_selected'));
            }

            $amount = 0.0;
            foreach ($bills as $bill) {
                $amount += $bill->remaining_amount;
            }
            $amount = round($amount, 2);

            $adminFee = round((float) $channel['admin_fee'], 2);
            $totalAmount = round($amount + $adminFee, 2);

            // Cancel any previously active VA for this student on the same channel to avoid duplicates.
            StudentVirtualAccount::query()
                ->where('student_id', $student->getKey())
                ->where('payment_channel_code', $channel['code'])
                ->where('status', StudentVirtualAccount::STATUS_ACTIVE)
                ->update(['status' => StudentVirtualAccount::STATUS_CANCELLED]);

            $vaCode = $this->buildUniqueVaCode($student, $channel['code']);
            $snapResult = $this->requestOptionalMidtransSnapToken(
                student: $student,
                orderId: $vaCode,
                grossAmount: (int) round($totalAmount),
                enabledPayments: $channel['midtrans_enabled_payments'],
            );

            return StudentVirtualAccount::query()->create([
                'student_id' => $student->getKey(),
                'va_code' => $vaCode,
                'payment_gateway' => $channel['gateway'],
                'payment_channel_code' => $channel['code'],
                'payment_channel_label' => $channel['label'],
                'midtrans_enabled_payments' => $channel['midtrans_enabled_payments'],
                'snap_token' => $snapResult['token'],
                'snap_redirect_url' => $snapResult['redirect_url'],
                'bill_ids' => $bills->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all(),
                'amount' => $amount,
                'admin_fee' => $adminFee,
                'total_amount' => $totalAmount,
                'expires_at' => now()->addDays(3),
                'status' => StudentVirtualAccount::STATUS_ACTIVE,
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Build complete logic-free payload for printable A4 Kwitansi Pembayaran
     * (/academic/rep-kwitansi/{payment}, zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    public function buildReceiptData(StudentPayment $payment): array
    {
        $payment->loadMissing(['student.studyProgram', 'academicPeriod', 'items']);

        /** @var Student $student */
        $student = $payment->student;
        $programName = $student->studyProgram !== null
            ? trim(sprintf('%s - %s', (string) ($student->studyProgram->degree_level ?? ''), (string) ($student->studyProgram->name ?? '')), ' -')
            : '-';

        $items = [];
        $sumAmount = 0.0;
        $sumFine = 0.0;
        $sumDiscount = 0.0;
        $sumPaid = 0.0;
        $no = 1;

        /** @var StudentPaymentItem $item */
        foreach ($payment->items as $item) {
            $amount = (float) $item->amount;
            $fine = (float) $item->fine_amount;
            $discount = (float) $item->discount_amount;
            $paid = (float) $item->paid_amount;

            $sumAmount += $amount;
            $sumFine += $fine;
            $sumDiscount += $discount;
            $sumPaid += $paid;

            $items[] = [
                'no' => $no++,
                'bill_code' => (string) $item->bill_code,
                'bill_type_label' => (string) $item->bill_type_label,
                'installment_number' => (int) $item->installment_number,
                'bill_month' => filled($item->bill_month) ? (string) $item->bill_month : '-',
                'amount_formatted' => $this->formatRupiah($amount),
                'fine_formatted' => $this->formatRupiah($fine),
                'discount_formatted' => $this->formatRupiah($discount),
                'paid_formatted' => $this->formatRupiah($paid),
            ];
        }

        if ($items === []) {
            $sumPaid = (float) $payment->amount;
        }

        $locale = app()->getLocale();
        $paidAtLabel = $payment->paid_at !== null
            ? $payment->paid_at->locale($locale)->translatedFormat('j F Y H:i')
            : now()->locale($locale)->translatedFormat('j F Y H:i');
        $dateOnlyLabel = $payment->paid_at !== null
            ? $payment->paid_at->locale($locale)->translatedFormat('j F Y')
            : now()->locale($locale)->translatedFormat('j F Y');

        return [
            'title' => __('academic.student_finance.receipt.title'),
            'heading' => __('academic.student_finance.receipt.heading'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'filename_slug' => 'kwitansi-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $payment->payment_code),
            'back_url' => StudentResource::getUrl('finance-history', ['record' => $student], panel: 'academic'),
            'kop' => $this->classReportService->buildKopHeader(),
            'meta' => [
                'payment_code' => (string) $payment->payment_code,
                'paid_at' => $paidAtLabel,
                'nim' => (string) ($student->nim ?: '-'),
                'student_name' => (string) ($student->full_name ?: '-'),
                'study_program' => $programName,
                'period' => (string) ($payment->academicPeriod?->name ?: $payment->academicPeriod?->code ?: '-'),
                'payment_method' => (string) $payment->payment_method,
                'payment_channel' => (string) $payment->payment_channel,
                'channel_mode' => $payment->is_online
                    ? __('academic.student_finance.receipt.online')
                    : __('academic.student_finance.receipt.offline'),
                'admin_fee_formatted' => $this->formatRupiah($payment->admin_fee),
                'amount_formatted' => $this->formatRupiah($payment->amount),
            ],
            'items' => $items,
            'totals' => [
                'amount_formatted' => $this->formatRupiah($sumAmount),
                'fine_formatted' => $this->formatRupiah($sumFine),
                'discount_formatted' => $this->formatRupiah($sumDiscount),
                'paid_formatted' => $this->formatRupiah($sumPaid),
            ],
            'signature' => [
                'date_label' => $dateOnlyLabel,
                'operator_title' => __('academic.student_finance.receipt.operator_title'),
                'operator_name' => filled($payment->operator_name)
                    ? (string) $payment->operator_name
                    : __('academic.student_finance.receipt.default_operator'),
            ],
        ];
    }

    /**
     * Build a deterministic, collision-free Virtual Account or payment order code.
     */
    public function buildUniqueVaCode(Student $student, string $channelCode): string
    {
        $nimClean = preg_replace('/[^0-9A-Za-z]/', '', (string) $student->nim) ?: (string) $student->getKey();
        $prefix = match ($channelCode) {
            'qris' => 'QRIS',
            'shopeepay' => 'SPAY',
            'btn_va' => 'VA-BTN',
            'bsi_va' => 'VA-BSI',
            'bca_va' => 'VA-BCA',
            default => 'VA',
        };

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = sprintf('%s-%s-%s', $prefix, $nimClean, Str::upper(Str::random(6)));

            if (! StudentVirtualAccount::query()->where('va_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return sprintf('%s-%s-%d', $prefix, $nimClean, time());
    }

    /**
     * Safely request a Midtrans Snap token locked to $enabledPayments when a server key is configured.
     * Catches all network/configuration failures cleanly so local dev & tests never break.
     *
     * @param  list<string>  $enabledPayments
     * @return array{token: ?string, redirect_url: ?string}
     */
    public function requestOptionalMidtransSnapToken(
        Student $student,
        string $orderId,
        int $grossAmount,
        array $enabledPayments,
    ): array {
        $serverKey = trim((string) (config('services.midtrans.server_key') ?: config('midtrans.server_key') ?: ''));
        $isProduction = (bool) (config('services.midtrans.is_production') ?? config('midtrans.is_production') ?? false);

        if ($serverKey === '') {
            try {
                $settings = app(IntegrationSettings::class);
                $serverKey = trim((string) ($settings->midtrans_server_key ?? ''));
                $isProduction = ($settings->midtrans_environment ?? 'sandbox') === 'production';
            } catch (Throwable) {
                $serverKey = '';
            }
        }

        if ($serverKey === '' || $grossAmount <= 0 || app()->runningUnitTests()) {
            return ['token' => null, 'redirect_url' => null];
        }

        $endpoint = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(8)
                ->post($endpoint, [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => $grossAmount,
                    ],
                    'enabled_payments' => $enabledPayments,
                    'customer_details' => [
                        'first_name' => (string) ($student->full_name ?: 'Student'),
                        'email' => (string) ($student->email ?: $student->campus_email ?: 'student@siakad.test'),
                        'phone' => (string) ($student->mobile_phone ?: $student->phone ?: ''),
                    ],
                ]);

            if ($response->successful()) {
                return [
                    'token' => is_string($response->json('token')) ? $response->json('token') : null,
                    'redirect_url' => is_string($response->json('redirect_url')) ? $response->json('redirect_url') : null,
                ];
            }
        } catch (Throwable) {
            // Gracefully fall back to local VA record when Midtrans is unreachable.
        }

        return ['token' => null, 'redirect_url' => null];
    }

    /**
     * @return array<string, string>
     */
    public function emptyUnpaidTotals(): array
    {
        return [
            'amount_formatted' => '0',
            'fine_formatted' => '0',
            'discount_formatted' => '0',
            'paid_formatted' => '0',
            'remaining_formatted' => '0',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function emptyPaidTotals(): array
    {
        return [
            'amount_formatted' => '0',
            'fine_formatted' => '0',
            'discount_formatted' => '0',
            'total_formatted' => '0',
        ];
    }
}
