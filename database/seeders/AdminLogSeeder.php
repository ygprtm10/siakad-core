<?php

namespace Database\Seeders;

use App\Models\Gate\AdminLoginLog;
use App\Models\Gate\AdminTransactionLog;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds realistic Admin Login Logs and Integration/System Transaction Logs
 * so /admin/list-log, /admin/repp-log, and /admin/list-trxlog render rich data immediately.
 */
class AdminLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedLoginLogs();
        $this->seedTransactionLogs();
    }

    /**
     * Seed realistic per-user login and logout activity rows with sequential activity counters.
     */
    private function seedLoginLogs(): void
    {
        $users = User::query()
            ->orderBy('id')
            ->limit(6)
            ->get();

        $baseTime = now()->subDays(3)->setTime(8, 15, 0);
        $ipPool = [
            '103.145.210.14',
            '103.145.210.27',
            '182.253.88.104',
            '36.84.129.51',
            '114.122.41.88',
            '127.0.0.1',
        ];
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36';

        foreach ($users as $index => $user) {
            $username = filled($user->username) ? (string) $user->username : (string) $user->email;
            $ipAddress = $ipPool[$index % count($ipPool)];

            $events = [
                [
                    'activity' => 'login',
                    'activity_sequence' => 1,
                    'logged_at' => $baseTime->copy()->addHours($index * 3),
                ],
                [
                    'activity' => 'logout',
                    'activity_sequence' => 2,
                    'logged_at' => $baseTime->copy()->addHours(($index * 3) + 2)->addMinutes(18),
                ],
                [
                    'activity' => 'login',
                    'activity_sequence' => 3,
                    'logged_at' => now()->subHours(max(1, 12 - $index))->subMinutes($index * 7),
                ],
            ];

            foreach ($events as $event) {
                AdminLoginLog::query()->firstOrCreate(
                    [
                        'user_id' => $user->getKey(),
                        'username' => $username,
                        'activity' => $event['activity'],
                        'activity_sequence' => $event['activity_sequence'],
                    ],
                    [
                        'user_name' => $user->name,
                        'ip_address' => $ipAddress,
                        'user_agent' => $userAgent,
                        'logged_at' => $event['logged_at'],
                    ],
                );
            }
        }
    }

    /**
     * Seed realistic INTEGRATOR, BRIDGEFEEDER, MIDTRANS, and SYSTEM transaction logs.
     */
    private function seedTransactionLogs(): void
    {
        $samples = [
            [
                'transaction_type' => 'INTEGRATOR',
                'transaction_code' => 'vc_kuliah_mahasiswa',
                'ip_address' => '103.145.210.14',
                'request_payload' => json_encode([
                    'view' => 'vc_kuliah_mahasiswa',
                    'id_periode' => '20261',
                    'kode_prodi' => '55201',
                    'limit' => 100,
                    'offset' => 0,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_payload' => json_encode([
                    'status' => 'ok',
                    'rows_fetched' => 42,
                    'synced' => 42,
                    'message' => 'Aktivasi kuliah mahasiswa berhasil disinkronkan.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_success' => true,
                'execution_time_seconds' => 0.2841,
                'executed_at' => now()->subHours(5)->subMinutes(12),
            ],
            [
                'transaction_type' => 'INTEGRATOR',
                'transaction_code' => 'vr_program_studi',
                'ip_address' => '103.145.210.14',
                'request_payload' => json_encode([
                    'view' => 'vr_program_studi',
                    'kode_pt' => '111022',
                    'active_only' => true,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_payload' => json_encode([
                    'status' => 'ok',
                    'rows_fetched' => 12,
                    'updated' => 12,
                    'message' => 'Referensi program studi berhasil diperbarui.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_success' => true,
                'execution_time_seconds' => 0.1523,
                'executed_at' => now()->subHours(4)->subMinutes(40),
            ],
            [
                'transaction_type' => 'INTEGRATOR',
                'transaction_code' => 'vc_nilai_mahasiswa',
                'ip_address' => '103.145.210.27',
                'request_payload' => json_encode([
                    'view' => 'vc_nilai_mahasiswa',
                    'id_periode' => '20261',
                    'kelas_kode' => 'IF-201-A',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_payload' => json_encode([
                    'status' => 'error',
                    'error_code' => 'FEEDER_902',
                    'message' => 'Periode pelaporan Neo Feeder belum dibuka untuk pengiriman nilai.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_success' => false,
                'execution_time_seconds' => 0.4190,
                'executed_at' => now()->subHours(3)->subMinutes(15),
            ],
            [
                'transaction_type' => 'BRIDGEFEEDER',
                'transaction_code' => 'BridgeFeeder:Kirim:biodata',
                'ip_address' => '103.145.210.14',
                'request_payload' => json_encode([
                    'entity' => 'biodata',
                    'period_id' => 1,
                    'study_program_id' => 1,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_payload' => json_encode([
                    'pushed' => 18,
                    'skipped' => 0,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_success' => true,
                'execution_time_seconds' => 0.6312,
                'executed_at' => now()->subHours(2)->subMinutes(5),
            ],
            [
                'transaction_type' => 'MIDTRANS',
                'transaction_code' => 'midtrans_notification',
                'ip_address' => '147.139.130.145',
                'request_payload' => json_encode([
                    'order_id' => 'FIN-20261-0001-QRIS',
                    'transaction_status' => 'settlement',
                    'payment_type' => 'qris',
                    'status_code' => '200',
                    'gross_amount' => '3500000.00',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_payload' => json_encode([
                    'status' => 'ok',
                    'payment_status' => 'verified',
                    'invoice_status' => 'paid',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_success' => true,
                'execution_time_seconds' => 0.0874,
                'executed_at' => now()->subHour()->subMinutes(22),
            ],
            [
                'transaction_type' => 'SYSTEM',
                'transaction_code' => 'work_unit_hierarchy_sync',
                'ip_address' => '127.0.0.1',
                'request_payload' => json_encode([
                    'trigger' => 'campus_settings_updated',
                    'scope' => 'full_hierarchy',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_payload' => json_encode([
                    'status' => 'ok',
                    'synced_units' => 15,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'is_success' => true,
                'execution_time_seconds' => 0.0418,
                'executed_at' => now()->subMinutes(35),
            ],
        ];

        foreach ($samples as $sample) {
            AdminTransactionLog::query()->firstOrCreate(
                [
                    'transaction_type' => $sample['transaction_type'],
                    'transaction_code' => $sample['transaction_code'],
                    'is_success' => $sample['is_success'],
                ],
                [
                    'ip_address' => $sample['ip_address'],
                    'request_payload' => $sample['request_payload'],
                    'response_payload' => $sample['response_payload'],
                    'execution_time_seconds' => $sample['execution_time_seconds'],
                    'executed_at' => $sample['executed_at'],
                ],
            );
        }
    }
}
