<?php

namespace Database\Seeders;

use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RegistrationType;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SPMB Registration master reference tables:
 * Admission Waves, Admission Tracks, Learning Systems, and Program Types.
 */
class SpmbReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedAdmissionWaves();
        $this->seedAdmissionTracks();
        $this->seedLearningSystems();
        $this->seedProgramTypes();
    }

    /**
     * Seed SPMB master admission waves (Gelombang).
     */
    private function seedAdmissionWaves(): void
    {
        $waves = [
            ['code' => '1', 'name' => 'Gelombang 1'],
            ['code' => '2', 'name' => 'Gelombang 2'],
            ['code' => '3', 'name' => 'Gelombang 3'],
            ['code' => 'KIP', 'name' => 'KIP Kuliah'],
            ['code' => 'RPL', 'name' => 'Rekognisi Pembelajaran Lampau'],
        ];

        foreach ($waves as $wave) {
            RefAdmissionWave::query()->updateOrCreate(
                ['code' => $wave['code']],
                ['name' => $wave['name']],
            );
        }
    }

    /**
     * Seed SPMB master admission tracks (Jalur Pendaftaran) linked to ref_registration_types.
     */
    private function seedAdmissionTracks(): void
    {
        $newStudentType = RegistrationType::query()->where('feeder_code', '1')->first()
            ?? RegistrationType::query()->first();

        $tracks = [
            [
                'code' => '1',
                'name' => 'PMB Kelas Reguler',
                'ref_registration_type_id' => $newStudentType?->getKey(),
                'description' => 'Jalur penerimaan mahasiswa baru kelas reguler',
                'track_group' => 'Reguler',
            ],
            [
                'code' => '2',
                'name' => 'Jalur Prestasi',
                'ref_registration_type_id' => $newStudentType?->getKey(),
                'description' => 'Jalur seleksi berbasis rapor dan prestasi',
                'track_group' => 'Beasiswa & Prestasi',
            ],
            [
                'code' => '3',
                'name' => 'Beasiswa Tahfidz',
                'ref_registration_type_id' => $newStudentType?->getKey(),
                'description' => 'Jalur beasiswa khusus penghafal Al-Quran',
                'track_group' => 'Beasiswa & Prestasi',
            ],
            [
                'code' => '4',
                'name' => 'Kelas Karyawan',
                'ref_registration_type_id' => $newStudentType?->getKey(),
                'description' => 'Jalur kuliah fleksibel bagi pekerja/profesional',
                'track_group' => 'Karyawan',
            ],
            [
                'code' => '5',
                'name' => 'Beasiswa KIP Kuliah',
                'ref_registration_type_id' => $newStudentType?->getKey(),
                'description' => 'Program bantuan biaya pendidikan KIP Kuliah',
                'track_group' => 'Beasiswa & Prestasi',
            ],
        ];

        foreach ($tracks as $track) {
            RefAdmissionTrack::query()->updateOrCreate(
                ['code' => $track['code']],
                [
                    'name' => $track['name'],
                    'ref_registration_type_id' => $track['ref_registration_type_id'],
                    'description' => $track['description'],
                    'track_group' => $track['track_group'],
                ],
            );
        }
    }

    /**
     * Seed master learning systems (Sistem Kuliah) shared by SIM Akademik and SPMB.
     */
    private function seedLearningSystems(): void
    {
        $systems = [
            [
                'code' => '1',
                'name' => 'Reguler',
                'description' => 'Perkuliahan reguler pagi/sore tatap muka',
            ],
            [
                'code' => '2',
                'name' => 'Pondok Pesantren',
                'description' => 'Perkuliahan terintegrasi program pendidikan pondok pesantren',
            ],
            [
                'code' => '3',
                'name' => 'Kelas Kerjasama',
                'description' => 'Perkuliahan program kemitraan dengan instansi atau lembaga',
            ],
            [
                'code' => '4',
                'name' => 'Kelas Paralel',
                'description' => 'Kelas paralel dengan jadwal perkuliahan fleksibel',
            ],
            [
                'code' => '5',
                'name' => 'RPL',
                'description' => 'Rekognisi Pembelajaran Lampau & transfer kredit',
            ],
        ];

        foreach ($systems as $system) {
            RefLearningSystem::query()->updateOrCreate(
                ['code' => $system['code']],
                [
                    'name' => $system['name'],
                    'description' => $system['description'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed SPMB master program types (Jenis Program).
     */
    private function seedProgramTypes(): void
    {
        $programTypes = [
            ['code' => 'IPA', 'name' => 'IPA', 'is_ipc' => false],
            ['code' => 'IPC', 'name' => 'IPC', 'is_ipc' => true],
            ['code' => 'IPS', 'name' => 'IPS', 'is_ipc' => false],
            ['code' => 'RPL', 'name' => 'RPL', 'is_ipc' => false],
        ];

        foreach ($programTypes as $programType) {
            RefProgramType::query()->updateOrCreate(
                ['code' => $programType['code']],
                [
                    'name' => $programType['name'],
                    'is_ipc' => $programType['is_ipc'],
                ],
            );
        }
    }
}
