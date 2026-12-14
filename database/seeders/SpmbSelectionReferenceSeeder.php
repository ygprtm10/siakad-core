<?php

namespace Database\Seeders;

use App\Enums\ReportCardAssessmentCategory;
use App\Enums\SelectionPassingBasis;
use App\Enums\SelectionRequirementInputType;
use App\Models\Reference\RefReportCardAssessment;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSchoolSubject;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA-aligned SPMB Selection master reference tables:
 * Requirement Types (system constants), Selection Types, Selection Compositions,
 * School Subjects, Report Card Assessments, and baseline Selection Requirements.
 */
class SpmbSelectionReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $requirementTypes = $this->seedRequirementTypes();
        $this->seedSelectionTypes();
        $this->seedSelectionCompositions();
        $subjects = $this->seedSchoolSubjects();
        $this->seedReportCardAssessments($subjects);
        $this->seedSelectionRequirements($requirementTypes);
    }

    /**
     * Seed the 5 system-locked SPMB requirement type constants (Jenis Syarat).
     *
     * @return array<string, RefRequirementType>
     */
    private function seedRequirementTypes(): array
    {
        $definitions = [
            [
                'code' => 'ADM',
                'name' => 'Administrasi',
                'requirement_groups' => null,
            ],
            [
                'code' => 'BM',
                'name' => 'Bidikmisi/KIP',
                'requirement_groups' => null,
            ],
            [
                'code' => 'DFU',
                'name' => 'Daftar Ulang',
                'requirement_groups' => null,
            ],
            [
                'code' => 'PRT',
                'name' => 'Portofolio RPL',
                'requirement_groups' => ['Pendidikan', 'Pengalaman Kerja', 'Sertifikat'],
            ],
            [
                'code' => 'UKT',
                'name' => 'Uang Kuliah Tunggal',
                'requirement_groups' => null,
            ],
        ];

        $seeded = [];

        foreach ($definitions as $item) {
            /** @var RefRequirementType $record */
            $record = RefRequirementType::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'requirement_groups' => $item['requirement_groups'],
                ],
            );

            $seeded[$item['code']] = $record;
        }

        return $seeded;
    }

    /**
     * Seed SPMB master selection types (Jenis Seleksi).
     */
    private function seedSelectionTypes(): void
    {
        $selectionTypes = [
            [
                'code' => 'KB',
                'name' => 'Kemampuan Bahasa',
                'passing_basis' => SelectionPassingBasis::Score->value,
                'is_mandatory' => true,
                'uses_room' => true,
                'is_test_free' => false,
                'is_cbt' => false,
                'requires_scheduled_upload' => false,
                'description' => 'Tes kemampuan bahasa untuk calon mahasiswa baru.',
            ],
            [
                'code' => 'RAPOR',
                'name' => 'Nilai Rapor Semester 1-5',
                'passing_basis' => SelectionPassingBasis::Score->value,
                'is_mandatory' => true,
                'uses_room' => false,
                'is_test_free' => true,
                'is_cbt' => false,
                'requires_scheduled_upload' => false,
                'description' => 'Seleksi berbasis nilai rata-rata rapor semester 1 sampai 5.',
            ],
            [
                'code' => 'PT',
                'name' => 'Proposal Tesis',
                'passing_basis' => SelectionPassingBasis::Score->value,
                'is_mandatory' => false,
                'uses_room' => false,
                'is_test_free' => false,
                'is_cbt' => false,
                'requires_scheduled_upload' => true,
                'description' => 'Penilaian dokumen proposal tesis untuk jenjang pascasarjana.',
            ],
            [
                'code' => 'ADM',
                'name' => 'SELEKSI ADMINISTRASI',
                'passing_basis' => SelectionPassingBasis::Completeness->value,
                'is_mandatory' => true,
                'uses_room' => false,
                'is_test_free' => true,
                'is_cbt' => false,
                'requires_scheduled_upload' => true,
                'description' => 'Pemeriksaan kelengkapan dan validitas berkas administrasi pendaftar.',
            ],
            [
                'code' => 'TBS',
                'name' => 'Tes Bidang Studi Prediktif',
                'passing_basis' => SelectionPassingBasis::Score->value,
                'is_mandatory' => true,
                'uses_room' => true,
                'is_test_free' => false,
                'is_cbt' => true,
                'requires_scheduled_upload' => false,
                'description' => 'Tes kompetensi bidang studi prediktif berbasis komputer.',
            ],
            [
                'code' => 'TO',
                'name' => 'Tes ONLINE',
                'passing_basis' => SelectionPassingBasis::Score->value,
                'is_mandatory' => false,
                'uses_room' => false,
                'is_test_free' => false,
                'is_cbt' => true,
                'requires_scheduled_upload' => false,
                'description' => 'Ujian seleksi daring melalui platform Computer Based Test.',
            ],
            [
                'code' => 'TPA',
                'name' => 'Tes Potensi Akademik',
                'passing_basis' => SelectionPassingBasis::Score->value,
                'is_mandatory' => true,
                'uses_room' => true,
                'is_test_free' => false,
                'is_cbt' => true,
                'requires_scheduled_upload' => false,
                'description' => 'Evaluasi kemampuan verbal, numerik, dan penalaran logis.',
            ],
            [
                'code' => 'WK',
                'name' => 'Wawancara Keagamaan',
                'passing_basis' => SelectionPassingBasis::Score->value,
                'is_mandatory' => false,
                'uses_room' => true,
                'is_test_free' => false,
                'is_cbt' => false,
                'requires_scheduled_upload' => false,
                'description' => 'Wawancara langsung terkait wawasan dan praktik keagamaan.',
            ],
        ];

        foreach ($selectionTypes as $item) {
            RefSelectionType::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'passing_basis' => $item['passing_basis'],
                    'is_mandatory' => $item['is_mandatory'],
                    'uses_room' => $item['uses_room'],
                    'is_test_free' => $item['is_test_free'],
                    'is_cbt' => $item['is_cbt'],
                    'requires_scheduled_upload' => $item['requires_scheduled_upload'],
                    'description' => $item['description'],
                ],
            );
        }
    }

    /**
     * Seed SPMB master selection compositions (Komposisi Seleksi).
     */
    private function seedSelectionCompositions(): void
    {
        $compositions = [
            ['code' => '01', 'name' => 'Tes Keagamaan'],
            ['code' => '02', 'name' => 'Tes Kemampuan Dasar'],
            ['code' => '03', 'name' => 'Tes Potensi Akademik'],
            ['code' => '04', 'name' => 'Tes Bidang Studi Prediktif'],
        ];

        foreach ($compositions as $item) {
            RefSelectionComposition::query()->updateOrCreate(
                ['code' => $item['code']],
                ['name' => $item['name']],
            );
        }
    }

    /**
     * Seed SPMB master school subjects (Mata Pelajaran).
     *
     * @return array<string, RefSchoolSubject>
     */
    private function seedSchoolSubjects(): array
    {
        $subjects = [
            ['code' => 'BIND', 'name' => 'Bahasa Indonesia'],
            ['code' => 'BING', 'name' => 'Bahasa Inggris'],
            ['code' => 'MTK', 'name' => 'Matematika'],
            ['code' => 'FIS', 'name' => 'Fisika'],
            ['code' => 'KIM', 'name' => 'Kimia'],
            ['code' => 'BIO', 'name' => 'Biologi'],
            ['code' => 'EKO', 'name' => 'Ekonomi'],
        ];

        $seeded = [];

        foreach ($subjects as $item) {
            /** @var RefSchoolSubject $record */
            $record = RefSchoolSubject::query()->updateOrCreate(
                ['code' => $item['code']],
                ['name' => $item['name']],
            );

            $seeded[$item['code']] = $record;
        }

        return $seeded;
    }

    /**
     * Seed SPMB master report card assessments (Penilaian Rapor).
     *
     * @param  array<string, RefSchoolSubject>  $subjects
     */
    private function seedReportCardAssessments(array $subjects): void
    {
        $assessments = [
            [
                'code' => 'AKR',
                'name' => 'Akreditasi Sekolah',
                'assessment_category' => ReportCardAssessmentCategory::SchoolAccreditation->value,
                'ref_school_subject_id' => null,
                'scoring_notes' => "A = 100\nB = 75\nC = 50",
            ],
            [
                'code' => 'KD',
                'name' => 'Kriteria Daerah Asal Sekolah',
                'assessment_category' => ReportCardAssessmentCategory::SchoolRegion->value,
                'ref_school_subject_id' => null,
                'scoring_notes' => "Dalam Provinsi = 100\nLuar Provinsi = 80",
            ],
            [
                'code' => 'PRT',
                'name' => 'Prestasi Non Akademik',
                'assessment_category' => ReportCardAssessmentCategory::Achievement->value,
                'ref_school_subject_id' => null,
                'scoring_notes' => "Internasional = 100\nNasional = 85\nProvinsi = 70",
            ],
            [
                'code' => 'RBIND',
                'name' => 'Rerata Nilai Bahasa Indonesia',
                'assessment_category' => ReportCardAssessmentCategory::AverageScore->value,
                'ref_school_subject_id' => $subjects['BIND']->getKey(),
                'scoring_notes' => 'Range Nilai 0 - 100',
            ],
            [
                'code' => 'RBING',
                'name' => 'Rerata Nilai Bahasa Inggris',
                'assessment_category' => ReportCardAssessmentCategory::AverageScore->value,
                'ref_school_subject_id' => $subjects['BING']->getKey(),
                'scoring_notes' => 'Range Nilai 0 - 100',
            ],
            [
                'code' => 'RMTK',
                'name' => 'Rerata Nilai Matematika',
                'assessment_category' => ReportCardAssessmentCategory::AverageScore->value,
                'ref_school_subject_id' => $subjects['MTK']->getKey(),
                'scoring_notes' => 'Range Nilai 0 - 100',
            ],
            [
                'code' => 'RM',
                'name' => 'Rerata Nilai Raport Semester 1 - 5',
                'assessment_category' => ReportCardAssessmentCategory::AverageScore->value,
                'ref_school_subject_id' => null,
                'scoring_notes' => 'Range Nilai 0 - 100',
            ],
        ];

        foreach ($assessments as $item) {
            RefReportCardAssessment::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'assessment_category' => $item['assessment_category'],
                    'ref_school_subject_id' => $item['ref_school_subject_id'],
                    'scoring_notes' => $item['scoring_notes'],
                ],
            );
        }
    }

    /**
     * Seed baseline SPMB selection requirements (Syarat Seleksi) with stage mappings.
     *
     * @param  array<string, RefRequirementType>  $requirementTypes
     */
    private function seedSelectionRequirements(array $requirementTypes): void
    {
        $requirements = [
            [
                'code' => 'AKTA',
                'name' => 'Akta Kelahiran',
                'requirement_input_type' => SelectionRequirementInputType::FileUpload->value,
                'type_code' => 'ADM',
                'requirement_group' => null,
                'points' => 0.00,
                'choice_options' => null,
                'stages' => ['ADM' => true, 'DFU' => true],
            ],
            [
                'code' => 'KK',
                'name' => 'Kartu Keluarga',
                'requirement_input_type' => SelectionRequirementInputType::FileUpload->value,
                'type_code' => 'ADM',
                'requirement_group' => null,
                'points' => 0.00,
                'choice_options' => null,
                'stages' => ['ADM' => true, 'DFU' => true],
            ],
            [
                'code' => 'KTP',
                'name' => 'KTP/SIM',
                'requirement_input_type' => SelectionRequirementInputType::FileUpload->value,
                'type_code' => 'ADM',
                'requirement_group' => null,
                'points' => 0.00,
                'choice_options' => null,
                'stages' => ['ADM' => true, 'DFU' => true],
            ],
            [
                'code' => 'FOTO',
                'name' => 'Pasfoto Warna Terbaru',
                'requirement_input_type' => SelectionRequirementInputType::FileUpload->value,
                'type_code' => 'ADM',
                'requirement_group' => null,
                'points' => 0.00,
                'choice_options' => null,
                'stages' => ['ADM' => true, 'DFU' => true],
            ],
            [
                'code' => 'KIP',
                'name' => 'Formulir KIP Kuliah',
                'requirement_input_type' => SelectionRequirementInputType::FileUpload->value,
                'type_code' => 'BM',
                'requirement_group' => null,
                'points' => 10.00,
                'choice_options' => null,
                'stages' => ['BM' => true],
            ],
            [
                'code' => 'IJAZAH',
                'name' => 'Ijazah Pendidikan Terakhir',
                'requirement_input_type' => SelectionRequirementInputType::FileUpload->value,
                'type_code' => 'PRT',
                'requirement_group' => 'Pendidikan',
                'points' => 15.00,
                'choice_options' => null,
                'stages' => ['ADM' => true, 'DFU' => true, 'PRT' => true],
            ],
            [
                'code' => 'UKT_INC',
                'name' => 'Kategori Penghasilan Orang Tua',
                'requirement_input_type' => SelectionRequirementInputType::OptionChoice->value,
                'type_code' => 'UKT',
                'requirement_group' => null,
                'points' => 20.00,
                'choice_options' => [
                    '< Rp 2.000.000',
                    'Rp 2.000.000 - Rp 5.000.000',
                    '> Rp 5.000.000',
                ],
                'stages' => ['UKT' => true],
            ],
        ];

        foreach ($requirements as $item) {
            $primaryType = $requirementTypes[$item['type_code']] ?? null;

            /** @var RefSelectionRequirement $requirement */
            $requirement = RefSelectionRequirement::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'requirement_input_type' => $item['requirement_input_type'],
                    'ref_requirement_type_id' => $primaryType?->getKey(),
                    'requirement_group' => $item['requirement_group'],
                    'points' => $item['points'],
                    'choice_options' => $item['choice_options'],
                ],
            );

            $syncPayload = [];

            foreach ($item['stages'] as $stageCode => $isRequired) {
                $stage = $requirementTypes[$stageCode] ?? null;

                if ($stage !== null) {
                    $syncPayload[$stage->getKey()] = ['is_required' => $isRequired];
                }
            }

            $requirement->requirementTypes()->sync($syncPayload);
        }
    }
}
