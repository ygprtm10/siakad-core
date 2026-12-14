<?php

namespace Database\Seeders;

use App\Enums\BridgefeederEntityType;
use App\Enums\BridgefeederSyncStatus;
use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Models\BridgeFeeder\BridgefeederRecord;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Services\BridgeFeeder\BridgefeederMappingService;
use App\Services\BridgeFeeder\BridgefeederSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

/**
 * Idempotently seeds BridgeFeeder default sandbox connection, study program mappings,
 * standard PDDikti source mappings, and initial staging records.
 */
class BridgefeederSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $existingConnection = BridgefeederConnection::query()
            ->where('name', 'Neo Feeder PDDikti')
            ->first();

        BridgefeederConnection::query()->updateOrCreate(
            ['name' => 'Neo Feeder PDDikti'],
            [
                'endpoint_url' => $existingConnection?->endpoint_url ?: 'http://localhost:3003/ws/sandbox2.php',
                'username' => $existingConnection?->username ?: 'feeder_sandbox',
                'encrypted_password' => $existingConnection?->encrypted_password ?: Crypt::encryptString('sandbox-password'),
                'mode' => $existingConnection?->mode ?: 'sandbox',
                'cascade_delete_class' => $existingConnection !== null ? (bool) $existingConnection->cascade_delete_class : true,
                'last_tested_at' => $existingConnection?->last_tested_at ?? now(),
                'last_latency_ms' => $existingConnection?->last_latency_ms ?? 24,
                'is_active' => true,
            ],
        );

        $mappingService = app(BridgefeederMappingService::class);
        $mappingService->autoConnectStudyPrograms();
        $mappingService->seedStandardSourceMappings();

        $syncService = app(BridgefeederSyncService::class);
        $syncService->runInitialPull();

        // Ensure at least one representative synced mirror entry exists for initial dashboard demonstration.
        $activePeriod = AcademicPeriod::query()->active()->first();
        $primaryProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->first()
            ?? StudyProgram::query()->withoutUnitScope()->first();

        if ($primaryProgram !== null) {
            BridgefeederRecord::query()->updateOrCreate(
                [
                    'entity_type' => BridgefeederEntityType::LecturePeriod->value,
                    'siakad_source_id' => sprintf('seed:period:%d:%d', $activePeriod?->getKey() ?? 0, $primaryProgram->getKey()),
                ],
                [
                    'ref_academic_period_id' => $activePeriod?->getKey(),
                    'ref_study_program_id' => $primaryProgram->getKey(),
                    'feeder_id' => 'bf-seed-period-'.$primaryProgram->code,
                    'record_code' => sprintf('%s-%s-SYNC', $activePeriod?->code ?? '20261', $primaryProgram->code),
                    'record_title' => sprintf('%s — %s (Synced Baseline)', $activePeriod?->name ?? '2026/2027 Odd', $primaryProgram->name),
                    'payload' => [
                        'period_code' => $activePeriod?->code ?? '20261',
                        'program_code' => $primaryProgram->code,
                    ],
                    'sync_status' => BridgefeederSyncStatus::Synced->value,
                    'validation_message' => null,
                    'last_downloaded_at' => now(),
                    'last_synced_at' => now(),
                ],
            );
        }
    }
}
