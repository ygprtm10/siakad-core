<?php

namespace Database\Seeders;

use App\Enums\ApplicantStatus;
use App\Enums\Gender;
use App\Enums\KipkPassingStatus;
use App\Enums\RequirementVerificationStatus;
use App\Enums\SelectionPassingStatus;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds baseline SPMB Selection operational records (applicant selection scores,
 * weighted compositions, ADM/UKT/BM requirement verifications, UKT brackets, and KIP-K candidates)
 * so all 6 Seleksi submenus render populated data immediately after migrate:fresh --seed.
 */
class SpmbSelectionOperationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->first();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->first();
        $scholarshipTrack = AdmissionTrack::query()->where('code', 'SCHOLARSHIP')->first() ?? $regularTrack;
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->first() ?? $regularTrack;

        $programs = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->get()->keyBy('code');
        $mnProgram = $programs->get('MN') ?? $programs->first();
        $akProgram = $programs->get('AK') ?? $mnProgram;

        if ($wave === null || $regularTrack === null || $mnProgram === null) {
            return;
        }

        $selectionTypes = RefSelectionType::query()->get()->keyBy('code');
        $compositions = RefSelectionComposition::query()->get()->keyBy('code');
        $requirementTypes = RefRequirementType::query()->get()->keyBy('code');
        $requirements = RefSelectionRequirement::query()->get()->keyBy('code');

        $admSel = $selectionTypes->get('ADM');
        $tpaSel = $selectionTypes->get('TPA');
        $raporSel = $selectionTypes->get('RAPOR');

        $admReqType = $requirementTypes->get('ADM');
        $uktReqType = $requirementTypes->get('UKT');
        $bmReqType = $requirementTypes->get('BM');

        $aktaReq = $requirements->get('AKTA');
        $kkReq = $requirements->get('KK');
        $ktpReq = $requirements->get('KTP');
        $fotoReq = $requirements->get('FOTO');
        $kipReq = $requirements->get('KIP');
        $uktIncReq = $requirements->get('UKT_INC');

        // 1. Aulia Rahma — Verified Regular applicant with ADM + TPA composition scores and UKT docs.
        /** @var Applicant $aulia */
        $aulia = Applicant::query()->updateOrCreate(
            ['registration_number' => 'PMB-2026-SEL-0001'],
            [
                'user_id' => null,
                'admission_wave_id' => $wave->getKey(),
                'admission_track_id' => $regularTrack->getKey(),
                'full_name' => 'Aulia Rahma',
                'gender' => Gender::Female,
                'birth_place' => 'Bandung',
                'birth_date' => '2008-03-14',
                'phone' => '081500001001',
                'email' => 'aulia.rahma@example.test',
                'high_school_name' => 'SMA Negeri 5 Bandung',
                'graduation_year' => 2026,
                'first_choice_program_id' => $mnProgram->getKey(),
                'second_choice_program_id' => $akProgram?->getKey(),
                'accepted_program_id' => $mnProgram->getKey(),
                'selection_score' => 87.25,
                'status' => ApplicantStatus::Verified,
                'submitted_at' => now()->subDays(5),
                'verified_at' => now()->subDays(3),
                'is_reregistered' => false,
                'ukt_accepted_docs' => 1,
                'ukt_score' => 35.00,
                'ukt_group_name' => 'Kelompok UKT 2',
                'ukt_amount' => 1000000.00,
                'is_ukt_validated' => false,
                'is_kipk_applicant' => false,
                'kipk_accepted_docs' => 0,
                'kipk_score' => null,
                'kipk_status' => KipkPassingStatus::Pending,
            ],
        );

        // 2. Bagas Pratama — Passed Scholarship applicant with ADM + RAPOR scores and UKT bracket.
        /** @var Applicant $bagas */
        $bagas = Applicant::query()->updateOrCreate(
            ['registration_number' => 'PMB-2026-SEL-0002'],
            [
                'user_id' => null,
                'admission_wave_id' => $wave->getKey(),
                'admission_track_id' => $scholarshipTrack->getKey(),
                'full_name' => 'Bagas Pratama',
                'gender' => Gender::Male,
                'birth_place' => 'Surabaya',
                'birth_date' => '2008-05-21',
                'phone' => '081500001002',
                'email' => 'bagas.pratama@example.test',
                'high_school_name' => 'SMA Negeri 2 Surabaya',
                'graduation_year' => 2026,
                'first_choice_program_id' => $akProgram?->getKey() ?? $mnProgram->getKey(),
                'second_choice_program_id' => $mnProgram->getKey(),
                'accepted_program_id' => $akProgram?->getKey() ?? $mnProgram->getKey(),
                'selection_score' => 94.00,
                'status' => ApplicantStatus::Passed,
                'submitted_at' => now()->subDays(7),
                'verified_at' => now()->subDays(5),
                'passed_at' => now()->subDays(2),
                'is_reregistered' => false,
                'ukt_accepted_docs' => 1,
                'ukt_score' => 65.00,
                'ukt_group_name' => 'Kelompok UKT 4',
                'ukt_amount' => 4000000.00,
                'is_ukt_validated' => false,
                'is_kipk_applicant' => false,
                'kipk_accepted_docs' => 0,
                'kipk_score' => null,
                'kipk_status' => KipkPassingStatus::Pending,
            ],
        );

        // 3. Citra Dewi — Passed KIP-Kuliah applicant with ADM, UKT, and BM (KIP) documents.
        /** @var Applicant $citra */
        $citra = Applicant::query()->updateOrCreate(
            ['registration_number' => 'PMB-2026-SEL-0003'],
            [
                'user_id' => null,
                'admission_wave_id' => $wave->getKey(),
                'admission_track_id' => $kipkTrack->getKey(),
                'full_name' => 'Citra Dewi',
                'gender' => Gender::Female,
                'birth_place' => 'Semarang',
                'birth_date' => '2008-08-09',
                'phone' => '081500001003',
                'email' => 'citra.dewi@example.test',
                'high_school_name' => 'SMA Negeri 1 Semarang',
                'graduation_year' => 2026,
                'first_choice_program_id' => $mnProgram->getKey(),
                'second_choice_program_id' => $akProgram?->getKey(),
                'accepted_program_id' => $mnProgram->getKey(),
                'selection_score' => 93.00,
                'status' => ApplicantStatus::Passed,
                'submitted_at' => now()->subDays(8),
                'verified_at' => now()->subDays(6),
                'passed_at' => now()->subDays(3),
                'is_reregistered' => false,
                'ukt_accepted_docs' => 1,
                'ukt_score' => 20.00,
                'ukt_group_name' => 'Kelompok UKT 1',
                'ukt_amount' => 500000.00,
                'is_ukt_validated' => false,
                'is_kipk_applicant' => true,
                'kipk_accepted_docs' => 1,
                'kipk_score' => 25.00,
                'kipk_status' => KipkPassingStatus::Pending,
            ],
        );

        // Seed selection stage scores & weighted compositions.
        if ($admSel !== null) {
            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $aulia->getKey(),
                    'ref_selection_type_id' => $admSel->getKey(),
                ],
                [
                    'exam_number' => 'EXM260001',
                    'score' => 90.00,
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Berkas administrasi lengkap dan sesuai.',
                ],
            );

            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $bagas->getKey(),
                    'ref_selection_type_id' => $admSel->getKey(),
                ],
                [
                    'exam_number' => 'BEA26001',
                    'score' => 100.00,
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Seluruh dokumen administrasi terverifikasi.',
                ],
            );

            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $citra->getKey(),
                    'ref_selection_type_id' => $admSel->getKey(),
                ],
                [
                    'exam_number' => 'KIP260001',
                    'score' => 100.00,
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Lolos seleksi administrasi jalur KIP Kuliah.',
                ],
            );
        }

        if ($tpaSel !== null) {
            $comp02 = $compositions->get('02');
            $comp03 = $compositions->get('03');

            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $aulia->getKey(),
                    'ref_selection_type_id' => $tpaSel->getKey(),
                ],
                [
                    'exam_number' => 'EXM260001',
                    'score' => 84.50,
                    'composition_scores' => [
                        [
                            'composition_id' => $comp02?->getKey(),
                            'composition_name' => $comp02?->name ?? 'Tes Kemampuan Dasar',
                            'weight' => 50.00,
                            'score' => 82.00,
                        ],
                        [
                            'composition_id' => $comp03?->getKey(),
                            'composition_name' => $comp03?->name ?? 'Tes Potensi Akademik',
                            'weight' => 50.00,
                            'score' => 87.00,
                        ],
                    ],
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Nilai TPA memenuhi batas passing grade.',
                ],
            );
        }

        if ($raporSel !== null) {
            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $bagas->getKey(),
                    'ref_selection_type_id' => $raporSel->getKey(),
                ],
                [
                    'exam_number' => 'BEA26001',
                    'score' => 88.00,
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Rerata rapor semester 1-5 sangat baik.',
                ],
            );

            AdmissionApplicantSelection::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $citra->getKey(),
                    'ref_selection_type_id' => $raporSel->getKey(),
                ],
                [
                    'exam_number' => 'KIP260001',
                    'score' => 86.00,
                    'passing_status' => SelectionPassingStatus::Passed,
                    'notes' => 'Memenuhi kriteria prestasi akademik KIP Kuliah.',
                ],
            );
        }

        // Seed ADM requirements across all 3 applicants.
        if ($admReqType !== null) {
            $admItems = array_filter([$aktaReq, $kkReq, $ktpReq, $fotoReq]);

            foreach ([$aulia, $bagas, $citra] as $applicant) {
                foreach ($admItems as $index => $req) {
                    $status = ($applicant->getKey() === $aulia->getKey() && $index === 3)
                        ? RequirementVerificationStatus::Pending
                        : RequirementVerificationStatus::Accepted;

                    AdmissionApplicantRequirement::query()->updateOrCreate(
                        [
                            'admission_applicant_id' => $applicant->getKey(),
                            'ref_selection_requirement_id' => $req->getKey(),
                        ],
                        [
                            'ref_requirement_type_id' => $admReqType->getKey(),
                            'file_path' => sprintf('spmb/requirements/%s-%s.pdf', strtolower($applicant->registration_number), strtolower((string) $req->code)),
                            'verification_status' => $status,
                            'requirement_points' => 25.00,
                            'choice_points' => 0.00,
                            'notes' => $status === RequirementVerificationStatus::Accepted ? 'Dokumen valid dan terbaca jelas.' : 'Menunggu pemeriksaan petugas.',
                            'verified_at' => $status === RequirementVerificationStatus::Accepted ? now()->subDays(2) : null,
                        ],
                    );
                }
            }
        }

        // Seed UKT requirements for UKT Pendaftar generation.
        if ($uktReqType !== null && $uktIncReq !== null) {
            $uktConfigs = [
                ['applicant' => $aulia, 'option' => 'Rp 2.000.000 - Rp 5.000.000', 'req_points' => 20.00, 'choice_points' => 15.00],
                ['applicant' => $bagas, 'option' => '> Rp 5.000.000', 'req_points' => 20.00, 'choice_points' => 45.00],
                ['applicant' => $citra, 'option' => '< Rp 2.000.000', 'req_points' => 20.00, 'choice_points' => 0.00],
            ];

            foreach ($uktConfigs as $cfg) {
                AdmissionApplicantRequirement::query()->updateOrCreate(
                    [
                        'admission_applicant_id' => $cfg['applicant']->getKey(),
                        'ref_selection_requirement_id' => $uktIncReq->getKey(),
                    ],
                    [
                        'ref_requirement_type_id' => $uktReqType->getKey(),
                        'selected_option' => $cfg['option'],
                        'verification_status' => RequirementVerificationStatus::Accepted,
                        'requirement_points' => $cfg['req_points'],
                        'choice_points' => $cfg['choice_points'],
                        'notes' => 'Terverifikasi sesuai slip gaji / surat keterangan penghasilan.',
                        'verified_at' => now()->subDays(2),
                    ],
                );
            }
        }

        // Seed BM (Bidikmisi/KIP) requirement for Citra Dewi.
        if ($bmReqType !== null && $kipReq !== null) {
            AdmissionApplicantRequirement::query()->updateOrCreate(
                [
                    'admission_applicant_id' => $citra->getKey(),
                    'ref_selection_requirement_id' => $kipReq->getKey(),
                ],
                [
                    'ref_requirement_type_id' => $bmReqType->getKey(),
                    'file_path' => 'spmb/requirements/pmb-2026-sel-0003-kip.pdf',
                    'verification_status' => RequirementVerificationStatus::Accepted,
                    'requirement_points' => 10.00,
                    'choice_points' => 15.00,
                    'notes' => 'Kartu peserta KIP Kuliah terverifikasi DTKS.',
                    'verified_at' => now()->subDays(2),
                ],
            );
        }
    }
}
