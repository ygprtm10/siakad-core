<?php

namespace Database\Seeders;

use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackQuestionnaire;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Admission\AdmissionTrackSelection;
use App\Models\Admission\AdmissionTrackSelectionComposition;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\AdmissionTrackTariff;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\DocumentType;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RefQuestionnaireQuestion;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA SPMB Registration Period metadata, Study Program Distributions
 * (quotas, passing grades, NIM prefixes), Form Tariffs, Questionnaires, and Document Requirements.
 */
class AdmissionPeriodSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $waves = AdmissionWave::query()->get()->keyBy('code');
        $tracks = AdmissionTrack::query()->get()->keyBy('code');
        $refWaves = RefAdmissionWave::query()->get()->keyBy('code');
        $refTracks = RefAdmissionTrack::query()->get()->keyBy('code');
        $refLearningSystems = RefLearningSystem::query()->get()->keyBy('code');
        $refRegistrationTypes = RegistrationType::query()->get()->keyBy('feeder_code');
        $refProgramTypes = RefProgramType::query()->get()->keyBy('code');
        $refSelectionTypes = RefSelectionType::query()->get()->keyBy('code');
        $refSelectionCompositions = RefSelectionComposition::query()->get()->keyBy('code');
        $refRequirementTypes = RefRequirementType::query()->get()->keyBy('code');
        $refSelectionRequirements = RefSelectionRequirement::query()->get()->keyBy('code');
        $refQuestionnaireQuestions = RefQuestionnaireQuestion::query()->orderBy('id')->get()->keyBy('code');
        $studyPrograms = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->orderBy('code')->get();
        $documentTypes = DocumentType::query()->where('is_active', true)->get();

        $periodReferenceMap = [
            'REGULAR_WAVE_1' => ['ref_wave' => '1', 'ref_track' => '1', 'ref_system' => '1', 'ref_reg_type' => '1'],
            'ACHIEVEMENT_RAPORT' => ['ref_wave' => '1', 'ref_track' => '2', 'ref_system' => '1', 'ref_reg_type' => '1'],
            'REGULAR' => ['ref_wave' => '1', 'ref_track' => '1', 'ref_system' => '4', 'ref_reg_type' => '1'],
            'SCHOLARSHIP' => ['ref_wave' => '1', 'ref_track' => '2', 'ref_system' => '1', 'ref_reg_type' => '1'],
            'KIPK' => ['ref_wave' => 'KIP', 'ref_track' => '5', 'ref_system' => '1', 'ref_reg_type' => '1'],
            'RPL_TRANSFER' => ['ref_wave' => 'RPL', 'ref_track' => '4', 'ref_system' => '5', 'ref_reg_type' => '11'],
            'POSTGRAD_REGULAR' => ['ref_wave' => '1', 'ref_track' => '4', 'ref_system' => '2', 'ref_reg_type' => '1'],
            'EARLY_BIRD_CLOSED' => ['ref_wave' => '2', 'ref_track' => '1', 'ref_system' => '1', 'ref_reg_type' => '1'],
        ];

        $periodConfigs = [
            'REGULAR_WAVE_1' => [
                'wave_code' => 'WAVE-2026-1',
                'registration_type_label' => 'Peserta Didik Baru',
                'education_level_label' => 'Sarjana (S1)',
                'selection_process_type' => 'Seleksi Bersama',
                'va_expiry_days' => 14,
                'max_unique_nik' => 2,
                'applicant_code_prefix' => '261REG',
                'applicant_code_digits' => 4,
                'exam_number_prefix' => 'UJN261',
                'exam_number_digits' => 4,
                'sort_order' => 1,
                'has_concentration' => false,
                'uses_report_card_scoring' => false,
                'allows_referral' => true,
                'notes' => 'Periode pendaftaran reguler gelombang 1 dengan verifikasi berkas daring dan tes potensi akademik.',
                'program_types' => [
                    ['code' => 'REG-PAGI', 'name' => 'Reguler Pagi', 'max_choices' => 2, 'is_active' => true],
                    ['code' => 'REG-SORE', 'name' => 'Reguler Sore / Karyawan', 'max_choices' => 2, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Verifikasi Berkas Administrasi', 'selection_type' => 'Administrasi', 'weight_percentage' => 30, 'sort_order' => 1, 'is_required' => true],
                    ['stage_name' => 'Tes Potensi Akademik (TPA)', 'selection_type' => 'CBT / Online', 'weight_percentage' => 70, 'sort_order' => 2, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Reguler Pagi', 'choice_count' => 1, 'amount' => 200000.00],
                    ['program_type' => 'Reguler Pagi', 'choice_count' => 2, 'amount' => 250000.00],
                    ['program_type' => 'Reguler Sore', 'choice_count' => 2, 'amount' => 300000.00],
                ],
            ],
            'ACHIEVEMENT_RAPORT' => [
                'wave_code' => 'WAVE-2026-1',
                'registration_type_label' => 'Peserta Didik Baru',
                'education_level_label' => 'Sarjana (S1)',
                'selection_process_type' => 'One Day Service',
                'va_expiry_days' => 14,
                'max_unique_nik' => 2,
                'applicant_code_prefix' => '261RPT',
                'applicant_code_digits' => 4,
                'exam_number_prefix' => 'RPT261',
                'exam_number_digits' => 3,
                'sort_order' => 2,
                'has_concentration' => false,
                'uses_report_card_scoring' => true,
                'allows_referral' => true,
                'notes' => 'Seleksi tanpa tes tulis berdasarkan rata-rata nilai rapor semester 1-5 dan piagam prestasi.',
                'program_types' => [
                    ['code' => 'REG-PAGI', 'name' => 'Reguler Penuh Waktu', 'max_choices' => 2, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Evaluasi Nilai Rapor Semester 1-5', 'selection_type' => 'Nilai Rapor', 'weight_percentage' => 60, 'sort_order' => 1, 'is_required' => true],
                    ['stage_name' => 'Penilaian Portofolio Prestasi', 'selection_type' => 'Portofolio', 'weight_percentage' => 40, 'sort_order' => 2, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Reguler Penuh Waktu', 'choice_count' => 1, 'amount' => 100000.00],
                    ['program_type' => 'Reguler Penuh Waktu', 'choice_count' => 2, 'amount' => 150000.00],
                ],
            ],
            'REGULAR' => [
                'wave_code' => 'WAVE-2026-1',
                'registration_type_label' => 'Peserta Didik Baru',
                'education_level_label' => 'Sarjana (S1)',
                'selection_process_type' => 'Seleksi Bersama',
                'va_expiry_days' => 14,
                'max_unique_nik' => 2,
                'applicant_code_prefix' => '26REG',
                'applicant_code_digits' => 4,
                'exam_number_prefix' => 'EXM26',
                'exam_number_digits' => 4,
                'sort_order' => 3,
                'has_concentration' => false,
                'uses_report_card_scoring' => false,
                'allows_referral' => true,
                'notes' => 'Jalur reguler standar sarjana (S1) dengan jadwal verifikasi berkala.',
                'program_types' => [
                    ['code' => 'FULLTIME', 'name' => 'Reguler Pagi', 'max_choices' => 2, 'is_active' => true],
                    ['code' => 'EVENING', 'name' => 'Kelas Malam', 'max_choices' => 2, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Verifikasi Administrasi', 'selection_type' => 'Administrasi', 'weight_percentage' => 40, 'sort_order' => 1, 'is_required' => true],
                    ['stage_name' => 'Ujian Saringan Masuk', 'selection_type' => 'Tes Tulis', 'weight_percentage' => 60, 'sort_order' => 2, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Reguler Pagi', 'choice_count' => 1, 'amount' => 200000.00],
                    ['program_type' => 'Reguler Pagi', 'choice_count' => 2, 'amount' => 250000.00],
                ],
            ],
            'SCHOLARSHIP' => [
                'wave_code' => 'WAVE-2026-1',
                'registration_type_label' => 'Peserta Didik Baru',
                'education_level_label' => 'Sarjana (S1)',
                'selection_process_type' => 'Seleksi Bersama',
                'va_expiry_days' => 10,
                'max_unique_nik' => 1,
                'applicant_code_prefix' => '26BEA',
                'applicant_code_digits' => 3,
                'exam_number_prefix' => 'BEA26',
                'exam_number_digits' => 3,
                'sort_order' => 4,
                'has_concentration' => false,
                'uses_report_card_scoring' => true,
                'allows_referral' => true,
                'notes' => 'Jalur Beasiswa Institusi 50% UKT berbasis nilai rapor dan wawancara motivasi.',
                'program_types' => [
                    ['code' => 'REG-BEA', 'name' => 'Reguler Beasiswa', 'max_choices' => 2, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Evaluasi Rapor & Prestasi', 'selection_type' => 'Nilai Rapor', 'weight_percentage' => 50, 'sort_order' => 1, 'is_required' => true],
                    ['stage_name' => 'Wawancara Beasiswa', 'selection_type' => 'Wawancara', 'weight_percentage' => 50, 'sort_order' => 2, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Reguler Beasiswa', 'choice_count' => 2, 'amount' => 125000.00],
                ],
            ],
            'KIPK' => [
                'wave_code' => 'WAVE-2026-1',
                'registration_type_label' => 'Peserta Didik Baru',
                'education_level_label' => 'Sarjana (S1)',
                'selection_process_type' => 'Seleksi Bersama',
                'va_expiry_days' => 14,
                'max_unique_nik' => 1,
                'applicant_code_prefix' => '26KIP',
                'applicant_code_digits' => 4,
                'exam_number_prefix' => 'KIP26',
                'exam_number_digits' => 4,
                'sort_order' => 5,
                'has_concentration' => false,
                'uses_report_card_scoring' => true,
                'allows_referral' => false,
                'notes' => 'Jalur KIP-Kuliah bebas biaya formulir (Rp 0) dan pembebasan penuh biaya kuliah sesuai kuota nasional.',
                'program_types' => [
                    ['code' => 'KIPK', 'name' => 'Reguler KIP-Kuliah', 'max_choices' => 2, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Verifikasi DTKS / Ekonomi KIP-K', 'selection_type' => 'Administrasi', 'weight_percentage' => 50, 'sort_order' => 1, 'is_required' => true],
                    ['stage_name' => 'Seleksi Akademik & Wawancara', 'selection_type' => 'Wawancara', 'weight_percentage' => 50, 'sort_order' => 2, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Reguler KIP-Kuliah', 'choice_count' => 2, 'amount' => 0.00],
                ],
            ],
            'RPL_TRANSFER' => [
                'wave_code' => 'WAVE-2026-RPL-1',
                'registration_type_label' => 'Pindahan / RPL',
                'education_level_label' => 'Sarjana (S1) — RPL',
                'selection_process_type' => 'One Day Service',
                'va_expiry_days' => 14,
                'max_unique_nik' => 1,
                'applicant_code_prefix' => '26RPL',
                'applicant_code_digits' => 3,
                'exam_number_prefix' => 'RPL26',
                'exam_number_digits' => 3,
                'sort_order' => 6,
                'has_concentration' => true,
                'uses_report_card_scoring' => false,
                'allows_referral' => true,
                'notes' => 'Jalur Rekognisi Pembelajaran Lampau (RPL) untuk lulusan diploma dan praktisi berpengalaman.',
                'program_types' => [
                    ['code' => 'HYBRID-RPL', 'name' => 'Hybrid / Eksekutif RPL', 'max_choices' => 1, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Asesmen Portofolio & Konversi SKS', 'selection_type' => 'Portofolio', 'weight_percentage' => 70, 'sort_order' => 1, 'is_required' => true],
                    ['stage_name' => 'Wawancara Kaprodi', 'selection_type' => 'Wawancara', 'weight_percentage' => 30, 'sort_order' => 2, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Hybrid / Eksekutif RPL', 'choice_count' => 1, 'amount' => 200000.00],
                ],
            ],
            'POSTGRAD_REGULAR' => [
                'wave_code' => 'WAVE-2026-S2-1',
                'registration_type_label' => 'Peserta Didik Baru',
                'education_level_label' => 'Magister (S2)',
                'selection_process_type' => 'Seleksi Bersama',
                'va_expiry_days' => 14,
                'max_unique_nik' => 1,
                'applicant_code_prefix' => '26S2',
                'applicant_code_digits' => 3,
                'exam_number_prefix' => 'PAS26',
                'exam_number_digits' => 3,
                'sort_order' => 7,
                'has_concentration' => true,
                'uses_report_card_scoring' => false,
                'allows_referral' => true,
                'notes' => 'Periode pendaftaran Program Magister (S2) kelas reguler akhir pekan dan hybrid.',
                'program_types' => [
                    ['code' => 'S2-HYBRID', 'name' => 'Hybrid Pascasarjana', 'max_choices' => 1, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Evaluasi Proposal Minat Riset', 'selection_type' => 'Portofolio', 'weight_percentage' => 50, 'sort_order' => 1, 'is_required' => true],
                    ['stage_name' => 'Wawancara Akademik Pascasarjana', 'selection_type' => 'Wawancara', 'weight_percentage' => 50, 'sort_order' => 2, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Hybrid Pascasarjana', 'choice_count' => 1, 'amount' => 350000.00],
                ],
            ],
            'EARLY_BIRD_CLOSED' => [
                'wave_code' => 'WAVE-2026-EARLY-CLOSED',
                'registration_type_label' => 'Peserta Didik Baru',
                'education_level_label' => 'Diploma 3 (D3)',
                'selection_process_type' => 'Seleksi Bersama',
                'va_expiry_days' => 7,
                'max_unique_nik' => 2,
                'applicant_code_prefix' => '26EBD',
                'applicant_code_digits' => 3,
                'exam_number_prefix' => 'EBD26',
                'exam_number_digits' => 3,
                'sort_order' => 8,
                'has_concentration' => false,
                'uses_report_card_scoring' => false,
                'allows_referral' => true,
                'notes' => 'Periode Early Bird gelombang awal yang telah ditutup; calon pendaftar diarahkan menjadi peminat.',
                'program_types' => [
                    ['code' => 'D3-PAGI', 'name' => 'Reguler Pagi', 'max_choices' => 2, 'is_active' => true],
                ],
                'selection_stages' => [
                    ['stage_name' => 'Seleksi Berkas Early Bird', 'selection_type' => 'Administrasi', 'weight_percentage' => 100, 'sort_order' => 1, 'is_required' => true],
                ],
                'tariffs' => [
                    ['program_type' => 'Reguler Pagi', 'choice_count' => 1, 'amount' => 200000.00],
                ],
            ],
        ];

        $defaultQuestionnaires = [
            ['sort_order' => 1, 'question' => 'Dari mana Anda mengetahui informasi penerimaan mahasiswa baru kampus ini?', 'is_required' => true],
            ['sort_order' => 2, 'question' => 'Apa alasan utama Anda memilih program studi pilihan pertama?', 'is_required' => true],
            ['sort_order' => 3, 'question' => 'Apakah Anda berencana mengajukan program beasiswa atau cicilan biaya kuliah?', 'is_required' => false],
        ];

        foreach ($periodConfigs as $trackCode => $config) {
            /** @var AdmissionTrack|null $track */
            $track = $tracks->get($trackCode);

            if ($track === null) {
                continue;
            }

            /** @var AdmissionWave|null $wave */
            $wave = $waves->get($config['wave_code']);
            $startDate = $wave?->start_date?->toDateString();
            $endDate = $wave?->end_date?->toDateString();
            $finalizationEnd = $wave?->end_date?->copy()->addDays(3)->toDateString();
            $reregStart = $wave?->start_date?->toDateString();
            $reregEnd = $wave?->end_date?->copy()->addDays(21)->toDateString();
            $isKipkTrack = $trackCode === 'KIPK';
            $isScholarshipTrack = in_array($trackCode, ['ACHIEVEMENT_RAPORT', 'SCHOLARSHIP'], true);
            $isGraduateOrRpl = in_array($trackCode, ['RPL_TRANSFER', 'POSTGRAD_REGULAR'], true);

            $refMap = $periodReferenceMap[$trackCode] ?? ['ref_wave' => '1', 'ref_track' => '1', 'ref_system' => '1', 'ref_reg_type' => '1'];
            $refWave = $refWaves->get($refMap['ref_wave']);
            $refTrack = $refTracks->get($refMap['ref_track']);
            $refSystem = $refLearningSystems->get($refMap['ref_system']);
            $refRegType = $refRegistrationTypes->get($refMap['ref_reg_type']) ?? $refRegistrationTypes->get('1');

            $track->update([
                'admission_wave_id' => $wave?->getKey(),
                'ref_admission_wave_id' => $refWave?->getKey(),
                'ref_admission_track_id' => $refTrack?->getKey(),
                'ref_learning_system_id' => $refSystem?->getKey(),
                'ref_registration_type_id' => $refRegType?->getKey(),
                'registration_type_id' => $refRegType?->getKey(),
                'registration_type_label' => $refRegType?->name ?? $config['registration_type_label'],
                'education_level_label' => $config['education_level_label'],
                'selection_process_type' => $config['selection_process_type'],
                'start_date' => $startDate,
                'end_date' => $endDate,
                'finalization_end_date' => $finalizationEnd,
                'reregistration_start_date' => $reregStart,
                'reregistration_end_date' => $reregEnd,
                'is_paid' => ! $isKipkTrack,
                'va_expiry_days' => $config['va_expiry_days'],
                'max_unique_nik' => $config['max_unique_nik'],
                'reregistration_reminder_days' => 3,
                'max_kipk_points' => $isKipkTrack ? 100 : 0,
                'applicant_code_prefix' => $config['applicant_code_prefix'],
                'applicant_code_digits' => $config['applicant_code_digits'],
                'exam_number_prefix' => $config['exam_number_prefix'],
                'exam_number_digits' => $config['exam_number_digits'],
                'sort_order' => $config['sort_order'],
                'has_concentration' => $config['has_concentration'],
                'uses_report_card_scoring' => $config['uses_report_card_scoring'],
                'allows_referral' => $config['allows_referral'],
                'max_entry_year' => (int) now()->year + 1,
                'max_graduation_year' => (int) now()->year + 1,
                'min_birth_date' => $isGraduateOrRpl ? null : '1990-01-01',
                'max_birth_date' => $isGraduateOrRpl ? null : '2012-12-31',
                'show_quota' => true,
                'show_pesantren_data' => false,
                'show_selection_score' => $isScholarshipTrack,
                'score_announcement_date' => null,
                'score_announcement_time' => null,
                'acceptance_announcement_date' => null,
                'acceptance_announcement_time' => null,
                'can_edit_biodata' => true,
                'can_change_program' => false,
                'can_choose_same_program' => false,
                'can_choose_same_faculty' => true,
                'allows_voucher' => ! $isKipkTrack,
                'opens_scholarship' => $isScholarshipTrack,
                'generate_selection_invoice_on_finalization' => false,
                'auto_pass_selection' => false,
                'notes' => $config['notes'],
                'track_detail_info' => sprintf(
                    '<p><strong>%s</strong> — %s</p><ul><li>Proses seleksi: %s.</li><li>Pendaftaran dilakukan secara daring melalui portal resmi PMB.</li></ul>',
                    e($track->name),
                    e($config['notes']),
                    e($config['selection_process_type']),
                ),
                'finalization_info' => '<p>Pastikan seluruh biodata sesuai KTP/KK dan berkas persyaratan telah diunggah dengan jelas sebelum menekan tombol <strong>Finalisasi Data</strong>. Setelah difinalisasi, data akan dikunci untuk diverifikasi panitia PMB.</p>',
                'registration_proof_info' => '<p>Simpan <strong>ID Pendaftar</strong> dan <strong>PIN Awal</strong> Anda sebagai bukti pendaftaran resmi. Selesaikan pembayaran formulir sebelum batas jatuh tempo agar akun Portal Pendaftar (<code>/spmbfront</code>) aktif secara otomatis.</p>',
                'exam_card_location_info' => '<p>Peserta diwajibkan melakukan peninjauan ruang atau uji coba perangkat seleksi daring paling lambat <strong>H-1 sebelum jadwal ujian</strong>.</p>',
                'exam_card_lateness_info' => '<p>Toleransi keterlambatan peserta maksimal <strong>15 menit</strong> sejak sesi ujian dimulai. Peserta yang melebihi batas waktu tidak diperkenankan mengikuti sesi berjalan.</p>',
                'exam_card_notes_info' => '<p>Bawa kartu identitas asli (KTP/Kartu Pelajar) serta kartu ujian yang telah dicetak dari Portal Pendaftar saat mengikuti seleksi.</p>',
                'accepted_info' => '<p><strong>Selamat!</strong> Anda dinyatakan lulus seleksi pada periode ini. Segera selesaikan pembayaran dan unggah berkas <strong>Daftar Ulang</strong> sebelum tenggat waktu untuk penerbitan NIM resmi.</p>',
                'rejected_info' => '<p>Terima kasih telah mengikuti proses seleksi. Anda masih dapat mendaftar pada gelombang atau jalur pendaftaran lainnya yang sedang dibuka.</p>',
                'program_types' => $config['program_types'],
                'selection_stages' => $config['selection_stages'],
            ]);

            $tariffTemplates = match ($trackCode) {
                'KIPK' => [
                    ['program_type_code' => 'IPA', 'amount' => 0.00],
                    ['program_type_code' => 'IPS', 'amount' => 0.00],
                ],
                'RPL_TRANSFER' => [
                    ['program_type_code' => 'RPL', 'amount' => 200000.00],
                ],
                'ACHIEVEMENT_RAPORT', 'SCHOLARSHIP' => [
                    ['program_type_code' => 'IPA', 'amount' => 150000.00],
                    ['program_type_code' => 'IPS', 'amount' => 150000.00],
                ],
                default => [
                    ['program_type_code' => 'IPA', 'amount' => 200000.00],
                    ['program_type_code' => 'IPS', 'amount' => 200000.00],
                ],
            };

            foreach ($tariffTemplates as $tariff) {
                $programType = $refProgramTypes->get($tariff['program_type_code']);

                if ($programType === null) {
                    continue;
                }

                AdmissionTrackTariff::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_program_type_id' => $programType->getKey(),
                    ],
                    [
                        'program_type' => $programType->name,
                        'choice_count' => 1,
                        'amount' => $tariff['amount'],
                        'end_date' => $endDate,
                    ],
                );
            }

            $questionCodes = ['1', '2', '8'];
            $sortOrder = 1;

            foreach ($questionCodes as $qCode) {
                /** @var RefQuestionnaireQuestion|null $masterQuestion */
                $masterQuestion = $refQuestionnaireQuestions->get($qCode);

                if ($masterQuestion === null) {
                    continue;
                }

                AdmissionTrackQuestionnaire::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_questionnaire_question_id' => $masterQuestion->getKey(),
                    ],
                    [
                        'question' => $masterQuestion->question,
                        'is_required' => $masterQuestion->is_required,
                        'sort_order' => $sortOrder++,
                    ],
                );
            }

            $admReqType = $refRequirementTypes->get('ADM');
            $dfuReqType = $refRequirementTypes->get('DFU');
            $bmReqType = $refRequirementTypes->get('BM');

            if ($admReqType !== null) {
                foreach (['AKTA', 'KK', 'KTP', 'FOTO'] as $reqCode) {
                    $reqMaster = $refSelectionRequirements->get($reqCode);

                    if ($reqMaster === null) {
                        continue;
                    }

                    AdmissionTrackRequirement::query()->updateOrCreate(
                        [
                            'admission_track_id' => $track->getKey(),
                            'ref_requirement_type_id' => $admReqType->getKey(),
                            'ref_selection_requirement_id' => $reqMaster->getKey(),
                        ],
                        [
                            'is_mandatory' => true,
                            'requires_upload' => true,
                            'document_count' => 1,
                        ],
                    );
                }
            }

            if ($dfuReqType !== null) {
                foreach (['IJAZAH', 'KK'] as $reqCode) {
                    $reqMaster = $refSelectionRequirements->get($reqCode);

                    if ($reqMaster === null) {
                        continue;
                    }

                    AdmissionTrackRequirement::query()->updateOrCreate(
                        [
                            'admission_track_id' => $track->getKey(),
                            'ref_requirement_type_id' => $dfuReqType->getKey(),
                            'ref_selection_requirement_id' => $reqMaster->getKey(),
                        ],
                        [
                            'is_mandatory' => true,
                            'requires_upload' => true,
                            'document_count' => 1,
                        ],
                    );
                }
            }

            if ($isKipkTrack && $bmReqType !== null && ($kipReq = $refSelectionRequirements->get('KIP')) !== null) {
                AdmissionTrackRequirement::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_requirement_type_id' => $bmReqType->getKey(),
                        'ref_selection_requirement_id' => $kipReq->getKey(),
                    ],
                    [
                        'is_mandatory' => true,
                        'requires_upload' => true,
                        'document_count' => 1,
                    ],
                );
            }

            $pivotData = [];
            foreach ($documentTypes as $docType) {
                $pivotData[$docType->getKey()] = [
                    'is_required' => (bool) $docType->is_required,
                    'notes' => null,
                ];
            }
            if ($pivotData !== []) {
                $track->requiredDocumentTypes()->syncWithoutDetaching($pivotData);
            }
        }

        // Seed sample Sebaran Program Studi (study program distributions with NIM prefixes & quotas)
        // on the primary undergraduate tracks so both Menu 1 and Menu 2 are immediately rich & demonstrable.
        $distributionTrackCodes = ['REGULAR_WAVE_1', 'REGULAR', 'ACHIEVEMENT_RAPORT', 'KIPK'];

        foreach ($distributionTrackCodes as $trackCode) {
            /** @var AdmissionTrack|null $track */
            $track = $tracks->get($trackCode);

            if ($track === null) {
                continue;
            }

            foreach ($studyPrograms as $program) {
                $isStem = in_array(strtoupper((string) $program->code), ['IF', 'TI', 'TE', 'TS'], true);
                $programTypeCode = $trackCode === 'RPL_TRANSFER' ? 'RPL' : ($isStem ? 'IPA' : 'IPC');
                $refProgramType = $refProgramTypes->get($programTypeCode);
                $choiceType = $refProgramType?->code ?? $programTypeCode;
                $quota = match ($trackCode) {
                    'KIPK' => 25,
                    'ACHIEVEMENT_RAPORT' => 35,
                    default => $isStem ? 80 : 60,
                };
                $passingGrade = match ($trackCode) {
                    'ACHIEVEMENT_RAPORT' => 75.00,
                    'KIPK' => 65.00,
                    default => 60.00,
                };
                $nimPrefix = sprintf('2026%s', strtoupper((string) $program->code));

                AdmissionTrackStudyProgram::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_study_program_id' => $program->getKey(),
                    ],
                    [
                        'ref_program_type_id' => $refProgramType?->getKey(),
                        'choice_type' => $choiceType,
                        'quota' => $quota,
                        'passing_grade' => $passingGrade,
                        'nim_prefix' => $nimPrefix,
                        'nim_sequence_digits' => 4,
                    ],
                );

                // Seed default relational selection stages (Seleksi Pendaftaran) for each assigned program.
                $admSelection = $refSelectionTypes->get('ADM');
                $primarySelection = in_array($trackCode, ['ACHIEVEMENT_RAPORT', 'KIPK'], true)
                    ? $refSelectionTypes->get('RAPOR')
                    : $refSelectionTypes->get('TPA');

                if ($admSelection !== null) {
                    AdmissionTrackSelection::query()->updateOrCreate(
                        [
                            'admission_track_id' => $track->getKey(),
                            'ref_study_program_id' => $program->getKey(),
                            'ref_selection_type_id' => $admSelection->getKey(),
                        ],
                        [
                            'sequence_order' => 1,
                            'weight_percentage' => 30.00,
                            'start_date' => $track->start_date?->toDateString(),
                            'end_date' => $track->end_date?->toDateString(),
                        ],
                    );
                }

                if ($primarySelection !== null) {
                    AdmissionTrackSelection::query()->updateOrCreate(
                        [
                            'admission_track_id' => $track->getKey(),
                            'ref_study_program_id' => $program->getKey(),
                            'ref_selection_type_id' => $primarySelection->getKey(),
                        ],
                        [
                            'sequence_order' => 2,
                            'weight_percentage' => 70.00,
                            'start_date' => $track->start_date?->toDateString(),
                            'end_date' => $track->end_date?->toDateString(),
                        ],
                    );
                }
            }

            // Seed default relational selection compositions (Komposisi Seleksi) per track.
            $tpaSelection = $refSelectionTypes->get('TPA');
            $ipaType = $refProgramTypes->get('IPA');
            $ipsType = $refProgramTypes->get('IPS');
            $comp01 = $refSelectionCompositions->get('01');
            $comp02 = $refSelectionCompositions->get('02');
            $comp03 = $refSelectionCompositions->get('03');

            if ($tpaSelection !== null && $ipaType !== null && $comp02 !== null && $comp03 !== null) {
                AdmissionTrackSelectionComposition::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_selection_type_id' => $tpaSelection->getKey(),
                        'ref_program_type_id' => $ipaType->getKey(),
                        'ref_selection_composition_id' => $comp02->getKey(),
                    ],
                    ['weight_percentage' => 50.00],
                );
                AdmissionTrackSelectionComposition::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_selection_type_id' => $tpaSelection->getKey(),
                        'ref_program_type_id' => $ipaType->getKey(),
                        'ref_selection_composition_id' => $comp03->getKey(),
                    ],
                    ['weight_percentage' => 50.00],
                );
            }

            if ($tpaSelection !== null && $ipsType !== null && $comp01 !== null && $comp02 !== null) {
                AdmissionTrackSelectionComposition::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_selection_type_id' => $tpaSelection->getKey(),
                        'ref_program_type_id' => $ipsType->getKey(),
                        'ref_selection_composition_id' => $comp01->getKey(),
                    ],
                    ['weight_percentage' => 40.00],
                );
                AdmissionTrackSelectionComposition::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_selection_type_id' => $tpaSelection->getKey(),
                        'ref_program_type_id' => $ipsType->getKey(),
                        'ref_selection_composition_id' => $comp02->getKey(),
                    ],
                    ['weight_percentage' => 60.00],
                );
            }
        }
    }
}
