<?php

namespace Database\Seeders;

use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\RefHonorRate;
use App\Models\Reference\RefHonorType;
use App\Models\Reference\RefRankGrade;
use App\Models\Reference\RefStructuralPosition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently seeds SEVIMA-aligned SIM Akademik (/academic)
 * Data Pelengkap > Pegawai reference catalogs:
 * - Employee Types (ref_employee_types — 3 lecturer rows)
 * - Rank Grades (ref_rank_grades — 14 rows ordered 1..14)
 * - Functional Positions (ref_functional_positions — intentionally left empty)
 * - Structural Positions (ref_structural_positions — 10 hierarchical rows)
 * - Lecturer Predicates (ref_lecturer_predicates — intentionally left empty)
 * - Honorarium Types (ref_honor_types — 3 rows)
 * - Honorarium Rates (ref_honor_rates — 2 default SKS rate rows)
 * - Employee Active Statuses (ref_employee_active_statuses — 16 rows, AA & TA system-protected)
 */
class EmployeeReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedEmployeeTypes();
        $this->seedRankGrades();
        $this->seedStructuralPositions();
        $this->seedHonorTypes();
        $this->seedHonorRates();
        $this->seedEmployeeActiveStatuses();
    }

    /**
     * Seed canonical SEVIMA lecturer employee types keyed by code.
     */
    private function seedEmployeeTypes(): void
    {
        $employeeTypes = [
            ['code' => 'DLB', 'name' => 'Dosen Luar Biasa'],
            ['code' => 'P1', 'name' => 'Dosen'],
            ['code' => 'UNUKB', 'name' => 'Dosen NIDN'],
        ];

        foreach ($employeeTypes as $employeeType) {
            RefEmployeeType::query()->updateOrCreate(
                ['code' => $employeeType['code']],
                [
                    'position_type' => RefEmployeeType::POSITION_TYPE_LECTURER,
                    'name' => $employeeType['name'],
                ],
            );
        }
    }

    /**
     * Seed the 14 canonical SEVIMA civil rank grades ordered 1..14.
     */
    private function seedRankGrades(): void
    {
        $rankGrades = [
            ['rank_code' => 'I A', 'name' => 'Juru Muda', 'sort_order' => 1],
            ['rank_code' => 'I B', 'name' => 'Juru Muda Tingkat I', 'sort_order' => 2],
            ['rank_code' => 'I C', 'name' => 'Juru', 'sort_order' => 3],
            ['rank_code' => 'I D', 'name' => 'Juru Tingkat I', 'sort_order' => 4],
            ['rank_code' => 'II A', 'name' => 'Pengatur Muda', 'sort_order' => 5],
            ['rank_code' => 'II B', 'name' => 'Pengatur Muda Tingkat I', 'sort_order' => 6],
            ['rank_code' => 'II C', 'name' => 'Pengatur', 'sort_order' => 7],
            ['rank_code' => 'II D', 'name' => 'Pengatur Tingkat I', 'sort_order' => 8],
            ['rank_code' => 'III A', 'name' => 'Penata Muda', 'sort_order' => 9],
            ['rank_code' => 'III B', 'name' => 'Penata Muda Tingkat I', 'sort_order' => 10],
            ['rank_code' => 'III C', 'name' => 'Penata', 'sort_order' => 11],
            ['rank_code' => 'III D', 'name' => 'Penata Tingkat I', 'sort_order' => 12],
            ['rank_code' => 'IV A', 'name' => 'Pembina', 'sort_order' => 13],
            ['rank_code' => 'IV B', 'name' => 'Pembina Tingkat I', 'sort_order' => 14],
        ];

        foreach ($rankGrades as $rankGrade) {
            RefRankGrade::query()->updateOrCreate(
                ['rank_code' => $rankGrade['rank_code']],
                [
                    'name' => $rankGrade['name'],
                    'sort_order' => $rankGrade['sort_order'],
                ],
            );
        }
    }

    /**
     * Seed the 10 hierarchical SEVIMA structural positions in display order.
     */
    private function seedStructuralPositions(): void
    {
        $positions = [
            ['code' => '1', 'name' => 'Rektor', 'parent_code' => null, 'sort_order' => 1],
            ['code' => '2', 'name' => 'Warek Bid. Akademik, Riset dan Kajian Strategis', 'parent_code' => null, 'sort_order' => 2],
            ['code' => '2.1', 'name' => 'Staff Ahli Bid. Akademik', 'parent_code' => '2', 'sort_order' => 3],
            ['code' => '3', 'name' => 'Warek Bid. SDM dan Kemahasiswaan', 'parent_code' => null, 'sort_order' => 4],
            ['code' => '4', 'name' => 'Warek Bid. Sapras dan Kerjasama', 'parent_code' => null, 'sort_order' => 5],
            ['code' => '4.1', 'name' => 'Staff Ahli Bid. Sapras', 'parent_code' => '4', 'sort_order' => 6],
            ['code' => '5', 'name' => 'Warek Bid. Promosi dan Bisnis', 'parent_code' => null, 'sort_order' => 7],
            ['code' => '6', 'name' => 'Kesekretariatan', 'parent_code' => null, 'sort_order' => 8],
            ['code' => '7', 'name' => 'Dekan Fakultas Keguruan dan Ilmu Pendidikan', 'parent_code' => null, 'sort_order' => 9],
            ['code' => '7.1', 'name' => 'Ketua Prodi Pendidikan Guru Sekolah Dasar', 'parent_code' => '7', 'sort_order' => 10],
        ];

        /** @var array<string, int> $idsByCode */
        $idsByCode = [];

        foreach ($positions as $position) {
            $parentId = $position['parent_code'] !== null
                ? ($idsByCode[$position['parent_code']] ?? RefStructuralPosition::query()->where('code', $position['parent_code'])->value('id'))
                : null;

            $record = RefStructuralPosition::query()->updateOrCreate(
                ['code' => $position['code']],
                [
                    'parent_id' => $parentId,
                    'name' => $position['name'],
                    'sort_order' => $position['sort_order'],
                ],
            );

            $idsByCode[$position['code']] = (int) $record->getKey();
        }
    }

    /**
     * Seed canonical SEVIMA honorarium types keyed by code.
     */
    private function seedHonorTypes(): void
    {
        $honorTypes = [
            ['code' => 'PRAKTIKUM', 'name' => 'Honor Praktikum'],
            ['code' => 'SKS', 'name' => 'Honor Mengajar'],
            ['code' => 'TRANSPORT', 'name' => 'Transport'],
        ];

        foreach ($honorTypes as $honorType) {
            RefHonorType::query()->updateOrCreate(
                ['code' => $honorType['code']],
                ['name' => $honorType['name']],
            );
        }
    }

    /**
     * Seed default SEVIMA honorarium rates dynamically by parent reference codes.
     */
    private function seedHonorRates(): void
    {
        $rates = [
            ['honor_type_code' => 'SKS', 'employee_type_code' => 'DLB', 'rate_amount' => 20000.00],
            ['honor_type_code' => 'SKS', 'employee_type_code' => 'UNUKB', 'rate_amount' => 25000.00],
        ];

        foreach ($rates as $rate) {
            $honorTypeId = RefHonorType::query()
                ->where('code', $rate['honor_type_code'])
                ->value('id');
            $employeeTypeId = RefEmployeeType::query()
                ->where('code', $rate['employee_type_code'])
                ->value('id');

            if ($honorTypeId === null || $employeeTypeId === null) {
                continue;
            }

            $existing = RefHonorRate::query()
                ->where('ref_honor_type_id', $honorTypeId)
                ->where('ref_employee_type_id', $employeeTypeId)
                ->whereNull('ref_functional_position_id')
                ->whereNull('ref_structural_position_id')
                ->whereNull('ref_education_level_id')
                ->first();

            if ($existing instanceof RefHonorRate) {
                $existing->update([
                    'rate_amount' => $rate['rate_amount'],
                ]);
            } else {
                RefHonorRate::query()->create([
                    'ref_honor_type_id' => $honorTypeId,
                    'ref_employee_type_id' => $employeeTypeId,
                    'ref_functional_position_id' => null,
                    'ref_structural_position_id' => null,
                    'ref_education_level_id' => null,
                    'rate_amount' => $rate['rate_amount'],
                ]);
            }
        }
    }

    /**
     * Seed the 16 canonical SEVIMA employee active statuses keyed by code and
     * clean up any legacy duplicate M5 row safely.
     */
    private function seedEmployeeActiveStatuses(): void
    {
        $statuses = [
            ['code' => 'AA', 'name' => 'Aktif', 'is_exit_status' => false, 'is_system' => true],
            ['code' => 'CL', 'name' => 'Cuti Luar Tanggungan', 'is_exit_status' => false, 'is_system' => false],
            ['code' => 'KH', 'name' => 'Kontrak Habis', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'M', 'name' => 'Meninggal Dunia', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'MD', 'name' => 'Mengundurkan Diri', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'MS', 'name' => 'Mangkir 5 Kali Berturut-turut', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PD', 'name' => 'Pensiun Dini', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PH', 'name' => 'PHK', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PL', 'name' => 'Pelanggaran', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PN', 'name' => 'Pensiun Normal', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'PS', 'name' => 'Pernikahan Sesama Karyawan', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'SB', 'name' => 'Kesalahan Berat', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'SP', 'name' => 'Sakit Berkepanjangan', 'is_exit_status' => true, 'is_system' => false],
            ['code' => 'TA', 'name' => 'Tidak Aktif', 'is_exit_status' => true, 'is_system' => true],
            ['code' => 'TB', 'name' => 'Tugas Belajar', 'is_exit_status' => false, 'is_system' => false],
            ['code' => 'TW', 'name' => 'Ditahan Pihak Berwajib', 'is_exit_status' => true, 'is_system' => false],
        ];

        foreach ($statuses as $status) {
            RefEmployeeActiveStatus::query()->updateOrCreate(
                ['code' => $status['code']],
                [
                    'name' => $status['name'],
                    'is_exit_status' => $status['is_exit_status'],
                    'is_system' => $status['is_system'],
                ],
            );
        }

        $duplicateM5 = RefEmployeeActiveStatus::query()->where('code', 'M5')->first();

        if ($duplicateM5 instanceof RefEmployeeActiveStatus) {
            $canonicalMsId = RefEmployeeActiveStatus::query()->where('code', 'MS')->value('id');

            if ($canonicalMsId !== null && Schema::hasTable('academic_lecturers') && Schema::hasColumn('academic_lecturers', 'employee_status_id')) {
                DB::table('academic_lecturers')
                    ->where('employee_status_id', $duplicateM5->getKey())
                    ->update(['employee_status_id' => (int) $canonicalMsId]);
            }

            $duplicateM5->delete();
        }
    }
}
