<?php

namespace Database\Seeders;

use App\Models\Academic\ShortSemesterPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Semester Pendek:
 * - Seeds historical ShortSemesterPeriod records (20223 down to 20133, all is_active = false)
 *   so Periode Semester Pendek displays realistic entries and Set Aktif / + Tambah Periode (20263) work immediately.
 * - Intentionally leaves short_semester_courses and short_semester_import_logs empty so
 *   Buka Mata Kuliah dan Kelas ("Data kosong") and Log Import ("Tidak ada data") start clean.
 */
class ShortSemesterPeriodsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('short_semester_periods')) {
            return;
        }

        for ($year = 2022; $year >= 2013; $year--) {
            $code = sprintf('%d3', $year);
            $academicYear = sprintf('%d/%d', $year, $year + 1);
            $name = sprintf('%d Pendek', $year);

            ShortSemesterPeriod::query()->updateOrCreate(
                ['code' => $code],
                [
                    'academic_year' => $academicYear,
                    'name' => $name,
                    'short_name' => $name,
                    'offering_start_date' => null,
                    'offering_end_date' => null,
                    'lecture_start_date' => null,
                    'lecture_end_date' => null,
                    'min_applicants' => 0,
                    'show_fee_estimation' => false,
                    'is_active' => false,
                ],
            );
        }
    }
}
