<?php

namespace Database\Seeders;

use App\Models\Finance\FinAcademicRule;
use App\Models\Finance\FinFrequency;
use App\Models\Finance\FinPartner;
use App\Models\Finance\FinTransactionAccount;
use App\Models\Finance\FinTransactionGroup;
use App\Models\Finance\FinTransactionType;
use App\Models\Finance\FinVoucher;
use App\Models\Finance\FinVoucherRule;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Seeder;

/**
 * Seeds finance transaction references, vouchers, academic rules, and partners.
 */
class FinanceReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = $this->seedTransactionTypes();
        $groups = $this->seedTransactionGroups($types);
        $frequencies = $this->seedFrequencies();
        $this->seedTransactionAccounts($groups, $frequencies);
        $this->seedVoucher();
        $this->seedAcademicRules();

        FinPartner::query()->updateOrCreate(['name' => 'BAZNAS'], [
            'city' => 'Pusat',
            'phone' => null,
            'email' => null,
            'is_active' => true,
        ]);
    }

    private function seedVoucher(): void
    {
        $periodId = AcademicPeriod::query()->where('code', '20251')->value('id')
            ?? AcademicPeriod::query()->where('name', '2025 Ganjil')->value('id')
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');
        $accountId = FinTransactionAccount::query()->where('code', 'FRM')->value('id');

        if ($periodId === null || $accountId === null) {
            return;
        }

        $voucher = FinVoucher::query()->updateOrCreate(['code' => 'KURBANPMB'], [
            'name' => 'Vocer Potongan Formulir',
            'start_period_id' => $periodId,
            'end_period_id' => $periodId,
            'expired_at' => '2025-07-03',
            'nominal_amount' => 100000.00,
            'budget_amount' => 0.00,
            'realized_amount' => 0.00,
        ]);

        FinVoucherRule::query()->updateOrCreate([
            'fin_voucher_id' => $voucher->getKey(),
            'fin_transaction_account_id' => $accountId,
        ], [
            'max_nominal' => 100.00,
        ]);
    }

    private function seedAcademicRules(): void
    {
        $rules = [
            'CUTI' => ['Mengambil Cuti', true, true],
            'DAU' => ['Daftar Ulang', false, true],
            'FNL' => ['Finalisasi Pendaftar', true, false],
            'KHS' => ['Melihat KHS', false, true],
            'KKN' => ['Kegiatan Pendukung', false, true],
            'KRS' => ['Pengambilan KRS reguler (Gasal/Genap)', true, true],
            'KRSSP' => ['Pengambilan KRS Semester Pendek', true, true],
            'MHS' => ['Generate Mahasiswa', false, true],
            'PRESENSI' => ['Presensi mahasiswa', false, true],
            'PROPOSAL' => ['Mengambil Proposal', true, true],
            'SELEKSI' => ['Seleksi Pendaftaran', true, false],
            'SKRIPSI' => ['Mengambil Skripsi', true, true],
            'UAS' => ['Mengikuti UAS', false, true],
            'UTS' => ['Mengikuti UTS', false, true],
            'WSD' => ['Mengikuti Wisuda', true, false],
            'YUD' => ['Mengikuti Yudisium', false, true],
        ];

        foreach ($rules as $code => [$name, $isEvent, $isAcademicRule]) {
            FinAcademicRule::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'is_event' => $isEvent,
                'is_academic_rule' => $isAcademicRule,
            ]);
        }
    }

    /**
     * Seed read-only finance transaction types (DEP, PAY, INV).
     *
     * @return array<string, FinTransactionType>
     */
    private function seedTransactionTypes(): array
    {
        $rows = [
            ['code' => 'DEP', 'name' => 'Deposit', 'number_format' => 'DEP/{{periode}}/{{urutan}}'],
            ['code' => 'PAY', 'name' => 'Pembayaran', 'number_format' => 'PAY/{{periode}}/{{urutan}}'],
            ['code' => 'INV', 'name' => 'Tagihan', 'number_format' => 'INV/{{periode}}/{{urutan}}'],
        ];

        $seeded = [];

        foreach ($rows as $row) {
            $seeded[$row['code']] = FinTransactionType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'number_format' => $row['number_format'],
                ],
            );
        }

        return $seeded;
    }

    /**
     * Seed baseline finance transaction groups under INV (DEP intentionally left empty by default).
     *
     * @param  array<string, FinTransactionType>  $types
     * @return array<string, FinTransactionGroup>
     */
    private function seedTransactionGroups(array $types): array
    {
        $invoiceType = $types['INV'];

        $rows = [
            [
                'code' => 'KUL',
                'name' => 'Kuliah',
                'user_type' => FinTransactionGroup::USER_TYPE_STUDENT,
            ],
            [
                'code' => 'FRM',
                'name' => 'Formulir',
                'user_type' => FinTransactionGroup::USER_TYPE_APPLICANT,
            ],
        ];

        $seeded = [];

        foreach ($rows as $row) {
            $seeded[$row['code']] = FinTransactionGroup::query()->updateOrCreate(
                [
                    'fin_transaction_type_id' => $invoiceType->getKey(),
                    'code' => $row['code'],
                ],
                [
                    'name' => $row['name'],
                    'user_type' => $row['user_type'],
                ],
            );
        }

        return $seeded;
    }

    /**
     * Seed all 11 SEVIMA-standard billing frequencies.
     *
     * @return array<string, FinFrequency>
     */
    private function seedFrequencies(): array
    {
        $rows = [
            ['code' => 'KK', 'name' => 'Tiap Transaksi', 'days_count' => null],
            ['code' => 'KL', 'name' => 'Kelulusan', 'days_count' => null],
            ['code' => 'KS', 'name' => 'Kuliah SKS', 'days_count' => null],
            ['code' => 'MC', 'name' => 'Mahasiswa Cuti', 'days_count' => null],
            ['code' => 'PM', 'name' => 'Pendaftaran', 'days_count' => null],
            ['code' => 'SL', 'name' => 'Seleksi Pendaftaran', 'days_count' => null],
            ['code' => 'WB', 'name' => 'Bulanan', 'days_count' => 30],
            ['code' => 'WH', 'name' => 'Harian', 'days_count' => 1],
            ['code' => 'WM', 'name' => 'Mingguan', 'days_count' => 7],
            ['code' => 'WS', 'name' => 'Semester', 'days_count' => 180],
            ['code' => 'WT', 'name' => 'Tahunan', 'days_count' => 365],
        ];

        $seeded = [];

        foreach ($rows as $row) {
            $seeded[$row['code']] = FinFrequency::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'days_count' => $row['days_count'],
                ],
            );
        }

        return $seeded;
    }

    /**
     * Seed the 10 standard finance transaction accounts.
     *
     * @param  array<string, FinTransactionGroup>  $groups
     * @param  array<string, FinFrequency>  $frequencies
     */
    private function seedTransactionAccounts(array $groups, array $frequencies): void
    {
        $rows = [
            ['code' => 'AM', 'name' => 'Almamater', 'group' => 'KUL', 'frequency' => 'SL', 'student' => true, 'applicant' => true],
            ['code' => 'Cuti', 'name' => 'Biaya Cuti', 'group' => 'KUL', 'frequency' => 'KK', 'student' => true, 'applicant' => false],
            ['code' => 'FRM', 'name' => 'Formulir', 'group' => 'FRM', 'frequency' => 'PM', 'student' => false, 'applicant' => true],
            ['code' => 'PA', 'name' => 'Pengembangan Akademik', 'group' => 'KUL', 'frequency' => 'SL', 'student' => true, 'applicant' => true],
            ['code' => 'PBM', 'name' => 'PKKMB', 'group' => 'KUL', 'frequency' => 'SL', 'student' => true, 'applicant' => true],
            ['code' => 'PG', 'name' => 'Pengembangan Gedung', 'group' => 'KUL', 'frequency' => 'SL', 'student' => true, 'applicant' => true],
            ['code' => 'PI', 'name' => 'Pengembangan Institusi', 'group' => 'KUL', 'frequency' => 'SL', 'student' => true, 'applicant' => true],
            ['code' => 'SP', 'name' => 'Surat penangguhan', 'group' => 'KUL', 'frequency' => 'SL', 'student' => true, 'applicant' => false],
            ['code' => 'UK', 'name' => 'UANG KULIAH SEMESTER', 'group' => 'KUL', 'frequency' => 'WS', 'student' => true, 'applicant' => true],
            ['code' => 'UPA', 'name' => 'UANG PENGEMBANGAN AKADEMIK', 'group' => 'KUL', 'frequency' => 'WS', 'student' => true, 'applicant' => true],
        ];

        foreach ($rows as $row) {
            FinTransactionAccount::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'fin_transaction_group_id' => $groups[$row['group']]->getKey(),
                    'neofeeder_fee_type' => null,
                    'fin_frequency_id' => $frequencies[$row['frequency']]->getKey(),
                    'applies_to_student' => $row['student'],
                    'applies_to_applicant' => $row['applicant'],
                    'generate_lecture' => true,
                    'use_edufin' => true,
                ],
            );
        }
    }
}
