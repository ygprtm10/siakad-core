<?php

namespace Database\Seeders;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\StudyProgramSettingService;
use App\Services\Academic\ThesisProposalService;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Proposal Tugas Akhir:
 * - 5 standard ThesisProposalStage records
 * - 4-6 hierarchical ThesisProposalStageRule records (University, Faculties, Study Programs)
 * - 4 synthetic dummy ThesisProposal records (2 unassigned, 2 with 2 supervisors each)
 */
class ThesisProposalSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedStages();
        $this->seedStageRules();
        $this->seedProposals();
    }

    private function seedStages(): void
    {
        $stages = [
            1 => 'Pengajuan Judul',
            2 => 'Perbaikan Seminar Proposal',
            3 => 'Perbaikan Sidang Skripsi',
            4 => 'Sidang Proposal',
            5 => 'Sidang Skripsi',
        ];

        foreach ($stages as $order => $name) {
            ThesisProposalStage::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $order],
            );
        }
    }

    private function seedStageRules(): void
    {
        $rules = [];

        $university = UniversityProfile::query()->first();
        if ($university instanceof UniversityProfile) {
            $rules[] = [
                'unit_key' => StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
                    (int) $university->getKey(),
                ),
                'unit_label' => (string) $university->name,
                'stage_count' => 4,
            ];
        }

        $faculties = Faculty::query()->orderBy('code')->take(2)->get();
        foreach ($faculties as $idx => $faculty) {
            $rules[] = [
                'unit_key' => StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_FACULTY,
                    (int) $faculty->getKey(),
                ),
                'unit_label' => (string) $faculty->name,
                'stage_count' => 3 - ($idx % 2),
            ];
        }

        $programs = StudyProgram::query()->withoutUnitScope()->orderBy('code')->take(3)->get();
        $programStageCounts = [4, 2, 1];
        foreach ($programs as $idx => $program) {
            $rules[] = [
                'unit_key' => StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    (int) $program->getKey(),
                ),
                'unit_label' => $program->formatted_name,
                'stage_count' => $programStageCounts[$idx] ?? 2,
            ];
        }

        foreach ($rules as $rule) {
            ThesisProposalStageRule::query()->updateOrCreate(
                [
                    'unit_key' => $rule['unit_key'],
                    'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
                ],
                [
                    'unit_label' => $rule['unit_label'],
                    'stage_count' => $rule['stage_count'],
                    'description' => sprintf('Terdapat %d tahap', $rule['stage_count']),
                ],
            );
        }
    }

    private function seedProposals(): void
    {
        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim')
            ->take(4)
            ->get()
            ->values();

        if ($students->isEmpty()) {
            return;
        }

        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->take(4)
            ->get()
            ->values();

        $templates = [
            [
                'topic' => 'Sistem Informasi Manajemen Akademik Terpadu',
                'topic_en' => 'Integrated Academic Management Information System',
                'title' => 'Perancangan Arsitektur Modul Penjadwalan Kuliah Adaptif Berbasis Layanan Web pada Perguruan Tinggi',
                'title_en' => 'Architectural Design of an Adaptive Web-Service Course Scheduling Module for Higher Education',
                'abstract' => 'Penelitian ini merancang arsitektur penjadwalan perkuliahan adaptif guna meminimalkan bentrok ruang dan beban mengajar dosen secara terukur.',
                'submission_date' => '2026-12-10',
                'exam_date' => '2026-12-28',
                'assign_supervisors' => false,
            ],
            [
                'topic' => 'Analitik Data Pembelajaran Mahasiswa',
                'topic_en' => 'Student Learning Data Analytics',
                'title' => 'Implementasi Model Klasifikasi Risiko Kelulusan Tepat Waktu Menggunakan Data Aktivitas Kuliah Semester',
                'title_en' => 'Implementation of On-Time Graduation Risk Classification Model Using Semester Study Activity Data',
                'abstract' => 'Studi ini mengevaluasi fitur aktivitas akademik mahasiswa per semester untuk mendukung deteksi dini risiko keterlambatan studi.',
                'submission_date' => '2026-12-12',
                'exam_date' => '2026-12-29',
                'assign_supervisors' => false,
            ],
            [
                'topic' => 'Keamanan Aplikasi Web dan Audit Transaksi',
                'topic_en' => 'Web Application Security and Transaction Auditing',
                'title' => 'Evaluasi Mekanisme Otorisasi Berbasis Cakupan Unit Kerja dan Pencatatan Jejak Audit pada Portal Kampus',
                'title_en' => 'Evaluation of Work-Unit Scoped Authorization and Audit Trail Mechanisms on Campus Portals',
                'abstract' => 'Penelitian ini menganalisis keandalan kontrol akses berbasis cakupan unit organisasi untuk mencegah kebocoran data lintas program studi.',
                'submission_date' => '2026-12-14',
                'exam_date' => '2026-12-30',
                'assign_supervisors' => true,
                'lecturer_offsets' => [0, 1],
            ],
            [
                'topic' => 'Otomasi Pelaporan dan Integrasi Data Pendidikan',
                'topic_en' => 'Education Data Reporting and Integration Automation',
                'title' => 'Pengembangan Mesin Validasi Pra-Kirim untuk Sinkronisasi Data Kurikulum dan Nilai Mahasiswa',
                'title_en' => 'Development of a Pre-Flight Validation Engine for Curriculum and Student Grade Synchronization',
                'abstract' => 'Kajian ini membangun rangkaian aturan validasi pra-kirim guna meningkatkan akurasi sinkronisasi pelaporan akademik nasional.',
                'submission_date' => '2026-12-16',
                'exam_date' => '2026-12-31',
                'assign_supervisors' => true,
                'lecturer_offsets' => [1, 2],
            ],
        ];

        $proposalService = app(ThesisProposalService::class);

        foreach ($templates as $index => $template) {
            $student = $students->get($index);
            if (! $student instanceof Student) {
                continue;
            }

            /** @var ThesisProposal $proposal */
            $proposal = ThesisProposal::query()->updateOrCreate(
                [
                    'student_id' => (int) $student->getKey(),
                    'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
                ],
                [
                    'submission_date' => $template['submission_date'],
                    'topic' => $template['topic'],
                    'topic_en' => $template['topic_en'],
                    'title' => $template['title'],
                    'title_en' => $template['title_en'],
                    'abstract' => $template['abstract'],
                    'status' => ThesisProposal::STATUS_ACTIVE,
                    'exam_date' => $template['exam_date'],
                ],
            );

            if (! empty($template['assign_supervisors']) && $lecturers->count() >= 2) {
                $offsets = $template['lecturer_offsets'] ?? [0, 1];
                $rows = [];

                foreach ($offsets as $offset) {
                    $lecturer = $lecturers->get($offset) ?? $lecturers->get($offset % $lecturers->count());
                    if ($lecturer instanceof Lecturer) {
                        $rows[] = ['employee_id' => (int) $lecturer->getKey()];
                    }
                }

                $proposalService->syncSupervisors($proposal, $rows);
            } else {
                $proposalService->syncSupervisors($proposal, []);
            }
        }
    }
}
