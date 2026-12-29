<?php

namespace Database\Seeders;

use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Services\Academic\ShortSemesterConfigService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for:
 * - Standard Sistem Kuliah entries (Kelas Paralel, Kelas Kerjasama, Pondok Pesantren, Reguler, RPL)
 * - ShortSemesterConfig rows for all RefStudyProgram records (default is_open = false)
 * - Linking YUDISIUM 20261 to WISUDA VI and ensuring eligible yudisium participants exist
 *   so CreateGraduationGroup & Generate Peserta preview modal display real counts immediately.
 */
class GraduationParticipantsAndShortSemesterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedLectureSystems();
        $this->seedShortSemesterConfigs();
        $this->seedGraduationYudisiumLinkage();
    }

    private function seedLectureSystems(): void
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return;
        }

        $standardSystems = [
            'PAR' => 'Kelas Paralel',
            'KJS' => 'Kelas Kerjasama',
            'PP' => 'Pondok Pesantren',
            'REG' => 'Reguler',
            'RPL' => 'RPL',
        ];

        foreach ($standardSystems as $code => $name) {
            $existingByName = RefLearningSystem::query()
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->first();

            if ($existingByName instanceof RefLearningSystem) {
                if (! $existingByName->is_active) {
                    $existingByName->update(['is_active' => true]);
                }

                continue;
            }

            RefLearningSystem::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedShortSemesterConfigs(): void
    {
        if (! Schema::hasTable('short_semester_configs') || ! Schema::hasTable('ref_study_programs')) {
            return;
        }

        app(ShortSemesterConfigService::class)->ensureConfigsExistForAllStudyPrograms();
    }

    private function seedGraduationYudisiumLinkage(): void
    {
        if (
            ! Schema::hasTable('graduation_periods')
            || ! Schema::hasTable('graduation_period_yudisium_period')
            || ! Schema::hasTable('yudisium_periods')
            || ! Schema::hasTable('yudisium_applications')
        ) {
            return;
        }

        $wisudaVi = GraduationPeriod::query()->where('name', 'WISUDA VI')->first()
            ?? GraduationPeriod::query()->orderByDesc('id')->first();

        $yudisium20261 = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->first()
            ?? YudisiumPeriod::query()->where('is_active', true)->orderByDesc('id')->first()
            ?? YudisiumPeriod::query()->orderByDesc('id')->first();

        if (! $wisudaVi instanceof GraduationPeriod || ! $yudisium20261 instanceof YudisiumPeriod) {
            return;
        }

        $wisudaVi->yudisiumPeriods()->syncWithoutDetaching([(int) $yudisium20261->getKey()]);

        // Ensure at least 2 confirmed yudisium participants exist under YUDISIUM 20261 for preview & generation
        $existingParticipantCount = YudisiumApplication::query()
            ->where('yudisium_period_id', (int) $yudisium20261->getKey())
            ->where('is_participant', true)
            ->count();

        if ($existingParticipantCount < 2) {
            $students = Student::query()
                ->withoutUnitScope()
                ->orderBy('id')
                ->limit(3)
                ->get();

            foreach ($students as $student) {
                YudisiumApplication::query()->updateOrCreate(
                    [
                        'student_id' => (int) $student->getKey(),
                        'yudisium_period_id' => (int) $yudisium20261->getKey(),
                    ],
                    [
                        'verification_status' => YudisiumApplication::STATUS_APPROVED,
                        'is_participant' => true,
                        'is_eligible_snapshot' => true,
                        'registered_at' => now()->subDays(10),
                        'approved_at' => now()->subDays(5),
                    ],
                );
            }
        }
    }
}
