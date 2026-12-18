<?php

namespace Database\Seeders;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureSession;
use App\Models\Academic\TeachingSchedule;
use App\Models\Academic\ThesisExam;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Idempotently seeds a representative lecturer (Awanis Hidayati) along with 6 teaching
 * schedules (18.00 SKS), completed early-semester & current-week scheduled lecture sessions,
 * and 7 thesis examination assignments for Portal > Pegawai schedule sub-navigation pages.
 */
class EmployeeScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $period = AcademicPeriod::query()
            ->where('name', '2026 Ganjil')
            ->orWhere('code', '20261')
            ->first()
            ?? AcademicPeriod::query()->active()->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $studyProgram = $this->resolveInformationSystemsProgram();
        $employee = $this->seedRepresentativeLecturer($studyProgram);
        $schedules = $this->seedTeachingSchedules($employee, $period, $studyProgram);
        $this->seedLectureSessions($employee, $period, $schedules);
        $this->seedThesisExams($employee);
    }

    /**
     * Match Sistem Informasi dynamically if seeded, otherwise fall back to the first available program.
     */
    private function resolveInformationSystemsProgram(): ?StudyProgram
    {
        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->get();

        $matched = $programs->first(static function (StudyProgram $program): bool {
            $name = mb_strtolower((string) $program->name);
            $code = mb_strtolower((string) $program->code);

            return str_contains($name, 'sistem informasi')
                || str_contains($name, 'information system')
                || $code === 'si';
        });

        return $matched instanceof StudyProgram ? $matched : $programs->first();
    }

    /**
     * Seed the representative lecturer profile using sanitized dummy contact details.
     */
    private function seedRepresentativeLecturer(?StudyProgram $studyProgram): Employee
    {
        $activeStatusId = RefEmployeeActiveStatus::query()->where('code', 'AA')->value('id');
        $islamReligionId = Religion::query()
            ->where('name', 'Islam')
            ->orWhere('feeder_code', '1')
            ->value('id');
        $employeeTypeId = RefEmployeeType::query()
            ->where('name', 'Dosen NIDN')
            ->orWhere('code', 'UNUKB')
            ->value('id')
            ?? RefEmployeeType::query()->value('id');
        $s2EducationId = RefEducationLevel::query()->where('code', 'S2')->value('id');

        $programId = $studyProgram?->getKey();

        return Employee::query()
            ->withoutUnitScope()
            ->updateOrCreate(
                ['nip' => '1110128901'],
                [
                    'nidn' => '1110128901',
                    'full_name' => 'Awanis Hidayati',
                    'front_title' => null,
                    'back_title' => 'S.ST., M.Ds.',
                    'gender' => Employee::GENDER_FEMALE,
                    'birth_place' => 'PONTIANAK',
                    'birth_date' => '1989-12-10',
                    'religion_id' => $islamReligionId,
                    'campus_email' => 'dosen.si01@example.test',
                    'personal_email' => null,
                    'email' => 'dosen.si01@example.test',
                    'homebase_type' => Employee::HOMEBASE_TYPE_STUDY_PROGRAM,
                    'homebase_id' => $programId,
                    'homebase_program_id' => $programId,
                    'employee_status_id' => $activeStatusId,
                    'employee_type_id' => $employeeTypeId,
                    'last_education_id' => $s2EducationId,
                    'alma_mater_university' => 'Institut Teknologi Bandung',
                    'alma_mater_study_program' => 'Desain',
                    'field_of_study' => 'Desain Komunikasi Visual & Interaksi Manusia-Komputer',
                    'academic_advisor_quota' => 25,
                    'thesis_advisor_quota' => 10,
                    'is_active' => true,
                ],
            );
    }

    /**
     * Seed 6 teaching schedules (total 18.00 SKS) for the active 2026 Ganjil period.
     *
     * @return list<array{schedule: TeachingSchedule, session_room: string}>
     */
    private function seedTeachingSchedules(
        Employee $employee,
        AcademicPeriod $period,
        ?StudyProgram $studyProgram,
    ): array {
        $classroomMap = RefClassroom::query()
            ->whereIn('code', ['SI02', 'SI03', 'SI04'])
            ->pluck('id', 'code');

        $definitions = [
            [
                'course_code' => 'SI1101',
                'course_name' => 'Pengantar Teknologi Informasi',
                'credits' => 3.00,
                'semester_number' => 1,
                'class_name' => 'A',
                'day_of_week' => 2,
                'start_time' => '08:30:00',
                'end_time' => '10:30:00',
                'room_label' => 'SI04',
                'session_room' => 'Sistem Informasi 04',
                'is_online' => false,
            ],
            [
                'course_code' => 'SI1102',
                'course_name' => 'Paket Program Niaga',
                'credits' => 3.00,
                'semester_number' => 1,
                'class_name' => 'A',
                'day_of_week' => 2,
                'start_time' => '10:30:00',
                'end_time' => '13:00:00',
                'room_label' => 'SI03',
                'session_room' => 'Sistem Informasi 03',
                'is_online' => false,
            ],
            [
                'course_code' => 'SI1527',
                'course_name' => 'Interaksi Manusia & Komputer',
                'credits' => 3.00,
                'semester_number' => 5,
                'class_name' => 'A',
                'day_of_week' => 3,
                'start_time' => '08:00:00',
                'end_time' => '10:30:00',
                'room_label' => 'SI02',
                'session_room' => 'Sistem Informasi 02',
                'is_online' => false,
            ],
            [
                'course_code' => 'SI1525',
                'course_name' => 'User Interface & User Experience (UI/UX)',
                'credits' => 3.00,
                'semester_number' => 5,
                'class_name' => 'A',
                'day_of_week' => 3,
                'start_time' => '10:30:00',
                'end_time' => '13:00:00',
                'room_label' => 'SI03',
                'session_room' => 'Sistem Informasi 03',
                'is_online' => false,
            ],
            [
                'course_code' => 'SI1525',
                'course_name' => 'User Interface & User Experience (UI/UX)',
                'credits' => 3.00,
                'semester_number' => 5,
                'class_name' => 'C',
                'day_of_week' => 6,
                'start_time' => '06:00:00',
                'end_time' => '07:00:00',
                'room_label' => 'SI04',
                'session_room' => 'Online',
                'is_online' => true,
            ],
            [
                'course_code' => 'SI1527',
                'course_name' => 'Interaksi Manusia & Komputer',
                'credits' => 3.00,
                'semester_number' => 5,
                'class_name' => 'C',
                'day_of_week' => 6,
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'room_label' => 'SI03',
                'session_room' => 'Online',
                'is_online' => true,
            ],
        ];

        $seeded = [];

        foreach ($definitions as $def) {
            $schedule = TeachingSchedule::query()->updateOrCreate(
                [
                    'employee_id' => $employee->getKey(),
                    'ref_academic_period_id' => $period->getKey(),
                    'course_code' => $def['course_code'],
                    'class_name' => $def['class_name'],
                ],
                [
                    'study_program_id' => $studyProgram?->getKey(),
                    'classroom_id' => $classroomMap->get($def['room_label']),
                    'room_label' => $def['room_label'],
                    'course_name' => $def['course_name'],
                    'credits' => $def['credits'],
                    'semester_number' => $def['semester_number'],
                    'day_of_week' => $def['day_of_week'],
                    'start_time' => $def['start_time'],
                    'end_time' => $def['end_time'],
                    'is_online' => $def['is_online'],
                ],
            );

            $seeded[] = [
                'schedule' => $schedule,
                'session_room' => $def['session_room'],
            ];
        }

        return $seeded;
    }

    /**
     * Seed completed sessions for the opening 2 weeks of 2026 Ganjil (15-26 Sep 2026) and
     * scheduled sessions for the current week of today() so Jadwal Minggu Ini renders immediately.
     *
     * @param  list<array{schedule: TeachingSchedule, session_room: string}>  $seededSchedules
     */
    private function seedLectureSessions(
        Employee $employee,
        AcademicPeriod $period,
        array $seededSchedules,
    ): void {
        // Opening two weeks of 2026 Ganjil (Monday 2026-09-14 and Monday 2026-09-21).
        $completedWeekStarts = [
            Carbon::parse('2026-09-14'),
            Carbon::parse('2026-09-21'),
        ];

        foreach ($completedWeekStarts as $weekMonday) {
            foreach ($seededSchedules as $item) {
                $schedule = $item['schedule'];
                $sessionDate = $weekMonday->copy()->addDays((int) $schedule->day_of_week - 1)->toDateString();

                $this->upsertLectureSession(
                    schedule: $schedule,
                    employee: $employee,
                    period: $period,
                    sessionDate: $sessionDate,
                    roomName: $item['session_room'],
                    topic: 'Kontrak Perkuliahan dan RPS',
                    status: LectureSession::STATUS_COMPLETED,
                );
            }
        }

        // Dynamic current week of today() (e.g. 14-20 Dec 2026) marked as scheduled (TERJADWAL).
        $currentMonday = now()->startOfWeek(Carbon::MONDAY);

        foreach ($seededSchedules as $item) {
            $schedule = $item['schedule'];
            $sessionDate = $currentMonday->copy()->addDays((int) $schedule->day_of_week - 1)->toDateString();

            $this->upsertLectureSession(
                schedule: $schedule,
                employee: $employee,
                period: $period,
                sessionDate: $sessionDate,
                roomName: $item['session_room'],
                topic: null,
                status: LectureSession::STATUS_SCHEDULED,
            );
        }
    }

    /**
     * Upsert a single lecture session using whereDate for SQLite and MySQL date-storage compatibility.
     */
    private function upsertLectureSession(
        TeachingSchedule $schedule,
        Employee $employee,
        AcademicPeriod $period,
        string $sessionDate,
        string $roomName,
        ?string $topic,
        string $status,
    ): void {
        $attributes = [
            'employee_id' => $employee->getKey(),
            'ref_academic_period_id' => $period->getKey(),
            'session_date' => $sessionDate,
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
            'session_type' => 'Kuliah',
            'topic' => $topic,
            'room_name' => $roomName,
            'status' => $status,
        ];

        $existing = LectureSession::query()
            ->where('teaching_schedule_id', $schedule->getKey())
            ->whereDate('session_date', $sessionDate)
            ->where('start_time', $schedule->start_time)
            ->first();

        if ($existing instanceof LectureSession) {
            $existing->fill($attributes)->save();

            return;
        }

        LectureSession::query()->create([
            'teaching_schedule_id' => $schedule->getKey(),
            ...$attributes,
        ]);
    }

    /**
     * Seed 7 representative thesis examination assignments spanning 2025-07-30 through 2026-07-02.
     */
    private function seedThesisExams(Employee $employee): void
    {
        $exams = [
            [
                'student_nim' => '2201010014',
                'student_name' => 'Rizky Pratama Putra',
                'exam_date' => '2026-07-02',
                'start_time' => '13:00:00',
                'end_time' => '14:00:00',
                'exam_stage' => ThesisExam::STAGE_FINAL,
                'roles' => ['Pembimbing'],
                'title' => 'Perancangan Ulang Antarmuka Portal Layanan Akademik Mahasiswa Berbasis Design Thinking',
                'room_name' => 'Ruang Sidang SI 01',
            ],
            [
                'student_nim' => '2201010028',
                'student_name' => 'Nadia Putri Lestari',
                'exam_date' => '2026-06-18',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'exam_stage' => ThesisExam::STAGE_PROPOSAL,
                'roles' => ['Pembimbing', 'Penguji'],
                'title' => 'Evaluasi Usability Aplikasi Mobile Pemesanan Produk UMKM Menggunakan Metode System Usability Scale',
                'room_name' => 'Ruang Sidang SI 02',
            ],
            [
                'student_nim' => '2201010035',
                'student_name' => 'Dimas Aditya Nugroho',
                'exam_date' => '2026-05-14',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'exam_stage' => ThesisExam::STAGE_PROPOSAL,
                'roles' => ['Penguji'],
                'title' => 'Implementasi Sistem Informasi Manajemen Inventaris Laboratorium Berbasis Web dengan QR Code',
                'room_name' => 'Sistem Informasi 04',
            ],
            [
                'student_nim' => '2101010042',
                'student_name' => 'Siti Rahmawati',
                'exam_date' => '2026-03-19',
                'start_time' => '13:30:00',
                'end_time' => '14:30:00',
                'exam_stage' => ThesisExam::STAGE_FINAL,
                'roles' => ['Pembimbing'],
                'title' => 'Analisis Pengalaman Pengguna pada Sistem Informasi Perpustakaan Digital Menggunakan User Experience Questionnaire',
                'room_name' => null,
            ],
            [
                'student_nim' => '2101010051',
                'student_name' => 'Fajar Ramadhan',
                'exam_date' => '2025-12-11',
                'start_time' => '10:30:00',
                'end_time' => '11:30:00',
                'exam_stage' => ThesisExam::STAGE_PROPOSAL,
                'roles' => ['Pembimbing'],
                'title' => 'Rancang Bangun Dashboard Visualisasi Data Kinerja Akademik Program Studi Berbasis Business Intelligence',
                'room_name' => 'Sistem Informasi 03',
            ],
            [
                'student_nim' => '2101010063',
                'student_name' => 'Aulia Nur Azizah',
                'exam_date' => '2025-10-09',
                'start_time' => '08:30:00',
                'end_time' => '09:30:00',
                'exam_stage' => ThesisExam::STAGE_PROPOSAL,
                'roles' => ['Penguji'],
                'title' => 'Pengembangan Aplikasi E-Learning Interaktif Mata Kuliah Pemrograman Dasar dengan Pendekatan Gamifikasi',
                'room_name' => null,
            ],
            [
                'student_nim' => '2101010079',
                'student_name' => 'Bagus Setiawan',
                'exam_date' => '2025-07-30',
                'start_time' => '14:00:00',
                'end_time' => '15:00:00',
                'exam_stage' => ThesisExam::STAGE_FINAL,
                'roles' => ['Pembimbing'],
                'title' => 'Perancangan Prototipe Aplikasi Layanan Konsultasi Akademik Mahasiswa Berbasis Human-Centered Design',
                'room_name' => 'Ruang Sidang SI 01',
            ],
        ];

        foreach ($exams as $exam) {
            $attributes = [
                'student_id' => null,
                'student_name' => $exam['student_name'],
                'exam_date' => $exam['exam_date'],
                'start_time' => $exam['start_time'],
                'end_time' => $exam['end_time'],
                'roles' => $exam['roles'],
                'title' => $exam['title'],
                'room_name' => $exam['room_name'],
            ];

            $existing = ThesisExam::query()
                ->where('employee_id', $employee->getKey())
                ->where('student_nim', $exam['student_nim'])
                ->whereDate('exam_date', $exam['exam_date'])
                ->where('exam_stage', $exam['exam_stage'])
                ->first();

            if ($existing instanceof ThesisExam) {
                $existing->fill($attributes)->save();

                continue;
            }

            ThesisExam::query()->create([
                'employee_id' => $employee->getKey(),
                'student_nim' => $exam['student_nim'],
                'exam_stage' => $exam['exam_stage'],
                ...$attributes,
            ]);
        }
    }
}
