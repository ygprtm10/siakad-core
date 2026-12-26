<?php

namespace Database\Seeders;

use App\Models\Academic\FinalThesisGradeElement;
use App\Models\Academic\ThesisRequirementReference;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder closing out SIM Akademik Perkuliahan > Data Tugas Akhir:
 * 1. 6 standard FinalThesisGradeElement rows (1a..2c)
 * 2. 15 standard ThesisRequirementReference rows (is_active = true).
 */
class FinalThesisClosureSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedGradeElements();
        $this->seedRequirementReferences();
    }

    private function seedGradeElements(): void
    {
        $elements = [
            1 => ['code' => '1a', 'name' => 'Relevansi antar isi bab'],
            2 => ['code' => '1b', 'name' => 'Kerapian dan Kecermatan Pengetikan'],
            3 => ['code' => '1c', 'name' => 'Orisinalitas'],
            4 => ['code' => '2a', 'name' => 'Penguasaan Materi'],
            5 => ['code' => '2b', 'name' => 'Penguasaan Metode Penelitian'],
            6 => ['code' => '2c', 'name' => 'Kemampuan Argumentasi'],
        ];

        foreach ($elements as $sortOrder => $row) {
            FinalThesisGradeElement::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'sort_order' => $sortOrder,
                ],
            );
        }
    }

    private function seedRequirementReferences(): void
    {
        $references = [
            'Scan Kartu Keluarga',
            'Kartu Bimbingan Proposal Skripsi',
            'Kartu Hadir Seminar (Minimal 10 Hadir Seminar)',
            'Sertifikat PENDEKAR (Pembentukan dan Evaluasi Karakter)',
            'Formulir Pendaftaran Seminar Proposal',
            'Draf Proposal (yang sudah disetujui dosen Pembimbing)',
            'Surat Bebas Plagiasi (maksimal 20%)',
            'Draf Skripsi (Sudah di-ACC Dosen Pembimbing)',
            'Scan Kartu Hadir Seminar',
            'Sertifikat KKN',
            'Surat Keterangan Bebas Tanggungan',
            'Transkrip Nilai Sementara',
            'Formulir Pendaftaran Sidang Skripsi',
            'Scan Akta Kelahiran',
            'Sertifikat TOEFL',
        ];

        foreach ($references as $name) {
            ThesisRequirementReference::query()->updateOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }
    }
}
