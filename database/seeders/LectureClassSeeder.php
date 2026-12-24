<?php

namespace Database\Seeders;

use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefMeetingType;
use App\Services\Academic\LectureClassService;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah
 * (SEVIMA list_kelas), seeding 6 lecture classes in 2026 Ganjil with realistic weekly
 * schedules, Sebaran pivots, and a multi-class dummy lecturer assignment so the live
 * SKS load banner and "Lihat Pengajaran" modal immediately display calculated totals.
 */
class LectureClassSeeder extends Seeder
{
    /**
     * Run the lecture class seeder.
     */
    public function run(): void
    {
        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $regularSystem = RefLearningSystem::query()
            ->where('name', 'Reguler')
            ->first()
            ?? RefLearningSystem::query()->orderBy('id')->first();

        if (! $regularSystem instanceof RefLearningSystem) {
            return;
        }

        $allSystemIds = RefLearningSystem::query()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $classSections = RefClassSection::query()->orderBy('code')->get()->values();
        $allStudentClassIds = $classSections->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $kuliahMeetingType = RefMeetingType::query()
            ->where('code', 'K')
            ->orWhere('name', 'Kuliah')
            ->first()
            ?? RefMeetingType::query()->orderBy('id')->first();
        $rooms = RefClassroom::query()->where('is_active', true)->orderBy('code')->get()->values();

        $employees = Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('id')
            ->take(4)
            ->get()
            ->values();

        if ($employees->isEmpty()) {
            return;
        }

        // Prefer seeded 2026 courses from CourseCatalogSeeder (AB1101..AB1105, AT 1101)
        $preferredCodes = ['AB1101', 'AB1102', 'AB1103', 'AB1104', 'AB1105', 'AT 1101'];
        $courses = Course::query()
            ->withoutUnitScope()
            ->where('curriculum_year', '2026')
            ->whereIn('code', $preferredCodes)
            ->orderBy('code')
            ->get()
            ->values();

        if ($courses->count() < 6) {
            $fallback = Course::query()
                ->withoutUnitScope()
                ->where('is_active', true)
                ->whereNotIn('id', $courses->pluck('id'))
                ->orderByDesc('curriculum_year')
                ->orderBy('code')
                ->take(6 - $courses->count())
                ->get();

            $courses = $courses->concat($fallback)->values();
        }

        if ($courses->isEmpty()) {
            return;
        }

        $primaryLecturer = $employees->get(0);
        $secondLecturer = $employees->get(1) ?? $primaryLecturer;
        $thirdLecturer = $employees->get(2) ?? $secondLecturer;

        $startDate = ($period->lecture_start_date ?? $period->start_date)?->format('Y-m-d') ?? '2026-09-14';
        $endDate = ($period->lecture_end_date ?? $period->end_date)?->format('Y-m-d') ?? '2027-01-01';
        $service = app(LectureClassService::class);

        $sampleContractHtml = '<h3>Ketentuan Umum Kontrak Perkuliahan</h3>'
            .'<p>Kontrak perkuliahan ini disepakati bersama antara dosen pengampu dan mahasiswa peserta kelas pada pertemuan pertama sebagai pedoman pelaksanaan perkuliahan satu semester.</p>'
            .'<h3>1. Ketentuan Kehadiran</h3>'
            .'<ul>'
            .'<li>Mahasiswa wajib menghadiri minimal <strong>75%</strong> dari total pertemuan terjadwal sebagai syarat mengikuti Ujian Akhir Semester (UAS).</li>'
            .'<li>Toleransi keterlambatan masuk kelas maksimal 15 menit setelah perkuliahan dimulai.</li>'
            .'<li>Izin ketidakhadiran karena sakit atau tugas resmi kampus wajib disertai surat keterangan yang sah.</li>'
            .'</ul>'
            .'<h3>2. Komposisi Evaluasi &amp; Penilaian</h3>'
            .'<ol>'
            .'<li>Kehadiran dan Partisipasi Aktif: 10%</li>'
            .'<li>Tugas Terstruktur / Studi Kasus: 30%</li>'
            .'<li>Ujian Tengah Semester (UTS): 25%</li>'
            .'<li>Ujian Akhir Semester (UAS): 35%</li>'
            .'</ol>'
            .'<h3>3. Etika Akademik</h3>'
            .'<ul>'
            .'<li>Segala bentuk plagiarisme dan kecurangan akademik pada tugas maupun ujian akan dikenakan sanksi sesuai peraturan akademik perguruan tinggi.</li>'
            .'<li>Mahasiswa diharapkan menjaga ketertiban kelas, berpakaian sopan, dan menghormati sesama peserta kelas.</li>'
            .'</ul>';

        $blueprints = [
            [
                'course_index' => 0,
                'name' => '1A',
                'capacity' => 50,
                'enrolled_count' => 34,
                'class_type' => LectureClass::CLASS_TYPE_CASE_METHOD,
                'teaching_method' => LectureClass::TEACHING_METHOD_SINGLE,
                'primary_employee_id' => $primaryLecturer->getKey(),
                'team_lecturers' => [],
                'student_class_index' => 0,
                'is_impactful_campus' => false,
                'is_biweekly_schedule' => false,
                'is_grade_locked' => false,
                'contract_content' => $sampleContractHtml,
                'schedules' => [
                    ['day_of_week' => 3, 'start_time' => '08:40', 'end_time' => '10:20', 'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE, 'room_index' => 0],
                ],
            ],
            [
                'course_index' => 1,
                'name' => '1A',
                'capacity' => 45,
                'enrolled_count' => 31,
                'class_type' => LectureClass::CLASS_TYPE_CASE_METHOD,
                'teaching_method' => LectureClass::TEACHING_METHOD_SINGLE,
                'primary_employee_id' => $primaryLecturer->getKey(),
                'team_lecturers' => [],
                'student_class_index' => 0,
                'is_impactful_campus' => false,
                'is_biweekly_schedule' => false,
                'is_grade_locked' => false,
                'schedules' => [
                    ['day_of_week' => 1, 'start_time' => '09:40', 'end_time' => '11:20', 'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE, 'room_index' => 1],
                ],
            ],
            [
                'course_index' => 2,
                'name' => '5A',
                'capacity' => 40,
                'enrolled_count' => 28,
                'class_type' => LectureClass::CLASS_TYPE_TEAM_BASED_PROJECT,
                'teaching_method' => LectureClass::TEACHING_METHOD_SINGLE,
                'primary_employee_id' => $primaryLecturer->getKey(),
                'team_lecturers' => [],
                'student_class_index' => 1,
                'is_impactful_campus' => true,
                'is_biweekly_schedule' => false,
                'is_grade_locked' => false,
                'schedules' => [
                    ['day_of_week' => 2, 'start_time' => '13:00', 'end_time' => '14:40', 'learning_method' => LectureClass::LEARNING_METHOD_HYBRID, 'room_index' => 2],
                ],
            ],
            [
                'course_index' => 3,
                'name' => '7A',
                'capacity' => 35,
                'enrolled_count' => 24,
                'class_type' => LectureClass::CLASS_TYPE_REGULAR,
                'teaching_method' => LectureClass::TEACHING_METHOD_TEAM,
                'primary_employee_id' => null,
                'team_lecturers' => [
                    ['employee_id' => $primaryLecturer->getKey(), 'sks_load' => null],
                    ['employee_id' => $secondLecturer->getKey(), 'sks_load' => null],
                ],
                'student_class_index' => 2,
                'is_impactful_campus' => false,
                'is_biweekly_schedule' => true,
                'is_grade_locked' => false,
                'schedules' => [
                    ['day_of_week' => 4, 'start_time' => '10:20', 'end_time' => '12:00', 'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE, 'room_index' => 0],
                ],
            ],
            [
                'course_index' => 4,
                'name' => '3A',
                'capacity' => 45,
                'enrolled_count' => 36,
                'class_type' => LectureClass::CLASS_TYPE_CASE_METHOD,
                'teaching_method' => LectureClass::TEACHING_METHOD_SINGLE,
                'primary_employee_id' => $secondLecturer->getKey(),
                'team_lecturers' => [],
                'student_class_index' => 1,
                'is_impactful_campus' => false,
                'is_biweekly_schedule' => false,
                'is_grade_locked' => true,
                'schedules' => [
                    ['day_of_week' => 5, 'start_time' => '08:00', 'end_time' => '09:40', 'learning_method' => LectureClass::LEARNING_METHOD_ONLINE, 'room_index' => null],
                ],
            ],
            [
                'course_index' => 5,
                'name' => '1B',
                'capacity' => 50,
                'enrolled_count' => 40,
                'class_type' => LectureClass::CLASS_TYPE_TEAM_BASED_PROJECT,
                'teaching_method' => LectureClass::TEACHING_METHOD_SINGLE,
                'primary_employee_id' => $thirdLecturer->getKey(),
                'team_lecturers' => [],
                'student_class_index' => 3,
                'is_impactful_campus' => false,
                'is_biweekly_schedule' => false,
                'is_grade_locked' => false,
                'schedules' => [
                    ['day_of_week' => 1, 'start_time' => '13:00', 'end_time' => '15:30', 'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE, 'room_index' => 1],
                ],
            ],
            [
                'course_index' => 0,
                'name' => '1B',
                'capacity' => 50,
                'enrolled_count' => 0,
                'class_type' => LectureClass::CLASS_TYPE_CASE_METHOD,
                'teaching_method' => LectureClass::TEACHING_METHOD_SINGLE,
                'primary_employee_id' => $secondLecturer->getKey(),
                'team_lecturers' => [],
                'student_class_index' => 1,
                'is_impactful_campus' => false,
                'is_biweekly_schedule' => false,
                'is_grade_locked' => false,
                'schedules' => [
                    ['day_of_week' => 3, 'start_time' => '10:30', 'end_time' => '12:10', 'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE, 'room_index' => 1],
                ],
            ],
        ];

        $courseCount = $courses->count();

        foreach ($blueprints as $blueprint) {
            /** @var Course|null $course */
            $course = $courses->get($blueprint['course_index'] % $courseCount);

            if (! $course instanceof Course) {
                continue;
            }

            $studentClass = $classSections->get($blueprint['student_class_index']) ?? $classSections->first();
            $curriculumYear = $course->curriculum_year_label;

            $class = LectureClass::query()->withoutUnitScope()->updateOrCreate(
                [
                    'ref_academic_period_id' => $period->getKey(),
                    'study_program_id' => $course->study_program_id,
                    'curriculum_year' => $curriculumYear,
                    'course_id' => $course->getKey(),
                    'name' => $blueprint['name'],
                ],
                [
                    'lecture_system_id' => $regularSystem->getKey(),
                    'student_class_id' => $studentClass?->getKey(),
                    'capacity' => $blueprint['capacity'],
                    'enrolled_count' => $blueprint['enrolled_count'],
                    'class_type' => $blueprint['class_type'],
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'meeting_count' => 16,
                    'is_impactful_campus' => $blueprint['is_impactful_campus'],
                    'teaching_method' => $blueprint['teaching_method'],
                    'is_biweekly_schedule' => $blueprint['is_biweekly_schedule'],
                    'is_grade_locked' => $blueprint['is_grade_locked'],
                    'contract_content' => $blueprint['contract_content'] ?? $sampleContractHtml,
                ],
            );

            $schedulePayload = [];

            foreach ($blueprint['schedules'] as $slot) {
                $room = $slot['room_index'] !== null ? $rooms->get($slot['room_index']) : null;

                $schedulePayload[] = [
                    'day_of_week' => $slot['day_of_week'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'meeting_type_id' => $kuliahMeetingType?->getKey(),
                    'learning_method' => $slot['learning_method'],
                    'room_id' => $room?->getKey(),
                ];
            }

            $service->syncClassDetails($class, [
                'teaching_method' => $blueprint['teaching_method'],
                'primary_employee_id' => $blueprint['primary_employee_id'],
                'team_lecturers' => $blueprint['team_lecturers'],
                'weekly_schedules' => $schedulePayload,
                'distributed_study_program_ids' => [(int) $course->study_program_id],
                'distributed_lecture_system_ids' => $allSystemIds !== [] ? [$regularSystem->getKey()] : [],
                'distributed_student_class_ids' => $studentClass !== null
                    ? [(int) $studentClass->getKey()]
                    : array_slice($allStudentClassIds, 0, 1),
            ]);
        }
    }
}
