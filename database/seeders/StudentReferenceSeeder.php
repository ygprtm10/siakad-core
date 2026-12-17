<?php

namespace Database\Seeders;

use App\Models\Reference\RefResidenceType;
use App\Models\Reference\RefSpecialNeed;
use App\Models\Reference\RefStudentStatus;
use App\Models\Reference\RefTransportation;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA & PDDikti aligned SIM Akademik (/academic)
 * Data Pelengkap > Mahasiswa references:
 * - Student Statuses (ref_student_statuses — 17 codes)
 * - Residence Types (ref_residence_types — 4 rows)
 * - Transportations (ref_transportations — 4 rows)
 * - Special Needs (ref_special_needs — 16 PDDikti rows)
 */
class StudentReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedStudentStatuses();
        $this->seedResidenceTypes();
        $this->seedTransportations();
        $this->seedSpecialNeeds();
    }

    /**
     * Seed the 14 visible SEVIMA student statuses plus 3 legend codes keyed by code.
     */
    private function seedStudentStatuses(): void
    {
        $statuses = [
            ['code' => 'A', 'name' => 'Aktif', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => true, 'is_system' => true],
            ['code' => 'C', 'name' => 'Cuti', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'D', 'name' => 'Drop Out / Dikeluarkan', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'F', 'name' => 'Alih Fungsi', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => false],
            ['code' => 'G', 'name' => 'Sedang Double Degree', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => true, 'is_system' => true],
            ['code' => 'H', 'name' => 'Hilang', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'K', 'name' => 'Mengundurkan Diri / Keluar', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'KM', 'name' => 'Kampus Merdeka', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => true, 'is_system' => true],
            ['code' => 'L', 'name' => 'Lulus', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'LL', 'name' => 'Lainnya', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'M', 'name' => 'Mutasi', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => false],
            ['code' => 'N', 'name' => 'Non Aktif', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'P', 'name' => 'Putus Studi', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'PN', 'name' => 'Pensiun', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => false],
            ['code' => 'T', 'name' => 'Transfer', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'U', 'name' => 'Menunggu Ukom', 'can_be_requested' => false, 'is_active' => true, 'is_attending_lecture' => false, 'is_system' => true],
            ['code' => 'W', 'name' => 'Wafat', 'can_be_requested' => false, 'is_active' => false, 'is_attending_lecture' => false, 'is_system' => true],
        ];

        foreach ($statuses as $status) {
            RefStudentStatus::query()->updateOrCreate(
                ['code' => $status['code']],
                [
                    'name' => $status['name'],
                    'can_be_requested' => $status['can_be_requested'],
                    'is_active' => $status['is_active'],
                    'is_attending_lecture' => $status['is_attending_lecture'],
                    'is_system' => $status['is_system'],
                ],
            );
        }
    }

    /**
     * Seed canonical SEVIMA residence types keyed by code.
     */
    private function seedResidenceTypes(): void
    {
        $residenceTypes = [
            ['code' => '0', 'name' => 'asrama'],
            ['code' => '1', 'name' => 'Kos'],
            ['code' => '2', 'name' => 'Rumah Orang Tua'],
            ['code' => '3', 'name' => 'Ikut keluarga'],
        ];

        foreach ($residenceTypes as $residenceType) {
            RefResidenceType::query()->updateOrCreate(
                ['code' => $residenceType['code']],
                ['name' => $residenceType['name']],
            );
        }
    }

    /**
     * Seed canonical SEVIMA student transportation modes keyed by code.
     */
    private function seedTransportations(): void
    {
        $transportations = [
            ['code' => '0', 'name' => 'kendaraan umum'],
            ['code' => '1', 'name' => 'Sepeda'],
            ['code' => '2', 'name' => 'Motor'],
            ['code' => '3', 'name' => 'Mobil'],
        ];

        foreach ($transportations as $transportation) {
            RefTransportation::query()->updateOrCreate(
                ['code' => $transportation['code']],
                ['name' => $transportation['name']],
            );
        }
    }

    /**
     * Seed the 16 standardized PDDikti / Neo Feeder special needs keyed by code.
     */
    private function seedSpecialNeeds(): void
    {
        $specialNeeds = [
            ['code' => 'A', 'name' => 'Tuna Netra'],
            ['code' => 'B', 'name' => 'Tuna Rungu'],
            ['code' => 'C', 'name' => 'Tuna Grahita Ringan'],
            ['code' => 'C1', 'name' => 'Tuna Grahita Sedang'],
            ['code' => 'D', 'name' => 'Tuna Daksa Ringan'],
            ['code' => 'D1', 'name' => 'Tuna Daksa Sedang'],
            ['code' => 'E', 'name' => 'Tuna Laras'],
            ['code' => 'F', 'name' => 'Tuna Wicara'],
            ['code' => 'H', 'name' => 'Hiperaktif'],
            ['code' => 'I', 'name' => 'Cerdas Istimewa'],
            ['code' => 'J', 'name' => 'Bakat Istimewa'],
            ['code' => 'K', 'name' => 'Kesulitan Belajar'],
            ['code' => 'N', 'name' => 'Narkoba'],
            ['code' => 'O', 'name' => 'Indigo'],
            ['code' => 'P', 'name' => 'Down Syndrome'],
            ['code' => 'Q', 'name' => 'Autis'],
        ];

        foreach ($specialNeeds as $specialNeed) {
            RefSpecialNeed::query()->updateOrCreate(
                ['code' => $specialNeed['code']],
                ['name' => $specialNeed['name']],
            );
        }
    }
}
