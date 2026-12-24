<?php

namespace Database\Seeders;

use App\Models\Reference\RefAcademicYear;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently seeds master Academic Years (ref_academic_years, 2026/2027 down to 2017/2018)
 * for SIM Akademik Perkuliahan > Data Kelas > Tahun Ajaran (ms-tahunajaran).
 */
class AcademicYearSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! Schema::hasTable('ref_academic_years')) {
            return;
        }

        for ($year = 2026; $year >= 2017; $year--) {
            RefAcademicYear::query()->updateOrCreate(
                ['year' => (string) $year],
                ['name' => sprintf('%d/%d', $year, $year + 1)],
            );
        }
    }
}
