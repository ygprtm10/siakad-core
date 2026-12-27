<?php

namespace Database\Seeders;

use App\Models\Academic\YudisiumPeriodRequirement;
use App\Models\Academic\YudisiumRequirement;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\YudisiumRequirementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Data Yudisium:
 * - Protected system default YudisiumRequirement rows: KTP (Default) & Pas Foto (Default)
 * - Descriptive Keterangan on File Skripsi Final
 * - Sample YudisiumPeriodRequirement for active 2026 Ganjil + root University attaching
 *   all active requirements (KTP & Pas Foto first, File Skripsi Final optional is_required = false)
 * - Leaves yudisium_pisn_import_logs empty initially so Periksa Status Upload PISN displays empty state.
 */
class YudisiumDetailAndRequirementsSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('yudisium_requirements')
            || ! Schema::hasTable('yudisium_period_requirements')
            || ! Schema::hasTable('yudisium_period_requirement_items')
        ) {
            return;
        }

        // 1. Ensure standard descriptive Keterangan on File Skripsi Final
        $finalThesisReq = YudisiumRequirement::query()
            ->where('name', 'File Skripsi Final')
            ->first();

        if ($finalThesisReq instanceof YudisiumRequirement && blank($finalThesisReq->description)) {
            $finalThesisReq->update([
                'description' => 'Unggah berkas naskah skripsi final yang telah disahkan dalam format PDF.',
            ]);
        }

        // 2. Seed protected system default rows idempotently (is_system_default = true)
        $ktpDefault = YudisiumRequirement::query()->updateOrCreate(
            ['name' => 'KTP (Default)'],
            [
                'description' => 'Foto/Scan KTP',
                'is_required' => true,
                'is_active' => true,
                'is_system_default' => true,
                'sort_order' => 10,
            ],
        );

        $photoDefault = YudisiumRequirement::query()->updateOrCreate(
            ['name' => 'Pas Foto (Default)'],
            [
                'description' => 'Upload Pas Foto',
                'is_required' => true,
                'is_active' => true,
                'is_system_default' => true,
                'sort_order' => 11,
            ],
        );

        // 3. Seed 1 sample YudisiumPeriodRequirement for active 2026 Ganjil + University root unit
        $activePeriod = AcademicPeriod::query()->where('code', '20261')->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $activePeriod instanceof AcademicPeriod) {
            return;
        }

        $requirementService = app(YudisiumRequirementService::class);
        $universityKey = $requirementService->resolveDefaultUnitKey();

        $existingSetting = YudisiumPeriodRequirement::query()
            ->where('ref_academic_period_id', (int) $activePeriod->getKey())
            ->where('unit_key', $universityKey)
            ->first();

        $otherActiveRequirements = YudisiumRequirement::query()
            ->where('is_active', true)
            ->whereNotIn('id', [(int) $ktpDefault->getKey(), (int) $photoDefault->getKey()])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $orderedItems = [
            [
                'yudisium_requirement_id' => (int) $ktpDefault->getKey(),
                'requires_upload' => true,
                'is_required' => true,
            ],
            [
                'yudisium_requirement_id' => (int) $photoDefault->getKey(),
                'requires_upload' => true,
                'is_required' => true,
            ],
        ];

        foreach ($otherActiveRequirements as $req) {
            $orderedItems[] = [
                'yudisium_requirement_id' => (int) $req->getKey(),
                'requires_upload' => true,
                'is_required' => $req->name !== 'File Skripsi Final',
            ];
        }

        $requirementService->syncPeriodRequirementSetting(
            headerData: [
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'unit_key' => $universityKey,
            ],
            items: $orderedItems,
            setting: $existingSetting,
        );
    }
}
