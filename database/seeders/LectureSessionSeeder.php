<?php

namespace Database\Seeders;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefMeetingType;
use App\Services\Academic\LectureSessionService;
use Illuminate\Database\Seeder;

/**
 * Idempotent seeder for SIM Akademik Perkuliahan > Data Kelas > Jadwal & Presensi
 * (SEVIMA list-jadwal). Seeds realistic dummy sessions across 3 consecutive days
 * relative to now() — yesterday, today (6 varied sessions), and tomorrow — with
 * assigned lecturers (including a substitute lecturer example) and dummy student
 * attendance rows so every list, view, edit, and modal workflow works immediately.
 */
class LectureSessionSeeder extends Seeder
{
    /**
     * Run the lecture session seeder.
     */
    public function run(): void
    {
        $classes = LectureClass::query()
            ->withoutUnitScope()
            ->with(['course', 'lecturers.employee', 'weeklySchedules'])
            ->orderBy('id')
            ->take(6)
            ->get()
            ->values();

        if ($classes->isEmpty()) {
            return;
        }

        $fallbackEmployees = Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('id')
            ->take(6)
            ->get()
            ->values();

        if ($fallbackEmployees->isEmpty()) {
            return;
        }

        $rooms = RefClassroom::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->values();

        $kuliahType = RefMeetingType::query()
            ->where('code', 'K')
            ->orWhere('name', 'Kuliah')
            ->first()
            ?? RefMeetingType::query()->orderBy('id')->first();

        $threeWeeksAgo = now()->subDays(21)->toDateString();
        $twoWeeksAgo = now()->subDays(14)->toDateString();
        $oneWeekAgo = now()->subDays(7)->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $nextWeek = now()->addDays(7)->toDateString();
        $twoWeeksAhead = now()->addDays(14)->toDateString();
        $service = app(LectureSessionService::class);

        $dummyStudents = [
            ['nim' => '202601001', 'name' => 'Raka Pratama'],
            ['nim' => '202601002', 'name' => 'Nadia Kusuma'],
            ['nim' => '202601003', 'name' => 'Dimas Saputra'],
            ['nim' => '202601004', 'name' => 'Aulia Rahma'],
            ['nim' => '202601005', 'name' => 'Bagas Mahendra'],
        ];

        $blueprints = [
            // Class 0 mixed timeline: Sessions 1-4 completed (read-only in Edit Massal)
            [
                'class_index' => 0,
                'session_number' => 1,
                'session_date' => $threeWeeksAgo,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_COMPLETED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 0,
                'location' => 'Gedung Utama Lt. 1',
                'planned_topic' => 'Kontrak Kuliah dan Pengantar Ruang Lingkup Mata Kuliah',
                'actual_topic' => 'Penyampaian kontrak belajar, RPS, dan pengenalan konsep dasar.',
                'notes' => 'Pertemuan pertama terlaksana sesuai jadwal.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                'student_statuses' => ['present', 'present', 'present', 'present', 'excused'],
            ],
            [
                'class_index' => 0,
                'session_number' => 2,
                'session_date' => $twoWeeksAgo,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_COMPLETED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 0,
                'location' => 'Gedung Utama Lt. 1',
                'planned_topic' => 'Landasan Teori dan Kerangka Berpikir Ilmiah',
                'actual_topic' => 'Diskusi mendalam mengenai landasan teori dan contoh terapan.',
                'notes' => 'Sesi berlangsung interaktif.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                'student_statuses' => ['present', 'present', 'present', 'sick', 'present'],
            ],
            [
                'class_index' => 0,
                'session_number' => 3,
                'session_date' => $oneWeekAgo,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_COMPLETED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 0,
                'location' => 'Gedung Utama Lt. 1',
                'planned_topic' => 'Analisis Kasus Terstruktur Bagian I',
                'actual_topic' => 'Pembahasan studi kasus lapangan secara berkelompok.',
                'notes' => 'Seluruh kelompok memaparkan hasil identifikasi masalah.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                'student_statuses' => ['present', 'present', 'present', 'present', 'present'],
            ],
            [
                'class_index' => 0,
                'session_number' => 4,
                'session_date' => $yesterday,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_COMPLETED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 0,
                'location' => 'Gedung Utama Lt. 1',
                'planned_topic' => 'Evaluasi Pemahaman Konsep dan Latihan Analisis',
                'actual_topic' => 'Kuis formatif dan umpan balik materi pekan 1-4.',
                'notes' => 'Pertemuan selesai tepat waktu.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                'student_statuses' => ['present', 'present', 'present', 'present', 'excused'],
            ],
            // Yesterday (completed historical sessions for other classes)
            [
                'class_index' => 1,
                'session_number' => 1,
                'session_date' => $yesterday,
                'start_time' => '10:00',
                'end_time' => '11:40',
                'status' => LectureClassSession::STATUS_COMPLETED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 1,
                'location' => 'Gedung Utama Lt. 2',
                'planned_topic' => 'Konsep Dasar dan Sejarah Perkembangan Disiplin Ilmu',
                'actual_topic' => 'Pemaparan teori pengantar dan diskusi studi kasus awal.',
                'notes' => 'Seluruh materi tersampaikan dengan baik.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                'student_statuses' => [],
            ],
            [
                'class_index' => 2,
                'session_number' => 1,
                'session_date' => $yesterday,
                'start_time' => '13:00',
                'end_time' => '14:40',
                'status' => LectureClassSession::STATUS_COMPLETED,
                'learning_method' => LectureClass::LEARNING_METHOD_HYBRID,
                'room_index' => 2,
                'location' => 'Ruang Hybrid & LMS Kampus',
                'planned_topic' => 'Pemetaan Masalah dan Pembentukan Kelompok Proyek',
                'actual_topic' => 'Pembagian kelompok proyek dan penjelasan rubrik penilaian.',
                'notes' => 'Dilaksanakan secara hybrid tanpa kendala.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                'student_statuses' => [],
            ],

            // Today (6 varied sessions: Class 0 session 5 scheduled + 3 scheduled, 1 started, 1 completed)
            [
                'class_index' => 0,
                'session_number' => 5,
                'session_date' => $today,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 0,
                'location' => 'Gedung Utama Lt. 1',
                'planned_topic' => 'Kerangka Teoretis dan Pendekatan Analisis Lanjutan',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 1,
                'session_number' => 2,
                'session_date' => $today,
                'start_time' => '09:30',
                'end_time' => '12:00',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 1,
                'location' => 'Gedung Utama Lt. 2',
                'planned_topic' => 'Studi Kasus Lapangan dan Diskusi Terbimbing',
                'actual_topic' => null,
                'notes' => 'Didampingi dosen pengganti untuk sesi studi kasus.',
                'seed_substitute' => true,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 2,
                'session_number' => 2,
                'session_date' => $today,
                'start_time' => '10:00',
                'end_time' => '11:40',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_HYBRID,
                'room_index' => 2,
                'location' => 'Ruang Hybrid & LMS Kampus',
                'planned_topic' => 'Analisis Permasalahan Lapangan dan Diskusi Kelompok',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 3,
                'session_number' => 2,
                'session_date' => $today,
                'start_time' => '12:00',
                'end_time' => '13:40',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 0,
                'location' => 'Gedung Utama Lt. 1',
                'planned_topic' => 'Metodologi Pengolahan Data dan Evaluasi Kinerja Sistem',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 4,
                'session_number' => 2,
                'session_date' => $today,
                'start_time' => '13:40',
                'end_time' => '15:20',
                'status' => LectureClassSession::STATUS_STARTED,
                'learning_method' => LectureClass::LEARNING_METHOD_ONLINE,
                'room_index' => null,
                'location' => 'Kelas Daring Sinkron',
                'planned_topic' => 'Implementasi Praktik dan Pembahasan Tugas Terstruktur',
                'actual_topic' => null,
                'notes' => 'Perkuliahan sedang berlangsung secara daring; presensi terbuka.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
                'student_statuses' => ['present', 'present', 'present', 'excused', 'sick'],
            ],
            [
                'class_index' => 5,
                'session_number' => 2,
                'session_date' => $today,
                'start_time' => '15:30',
                'end_time' => '17:10',
                'status' => LectureClassSession::STATUS_COMPLETED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 1,
                'location' => 'Gedung Utama Lt. 2',
                'planned_topic' => 'Review Materi dan Presentasi Proyek Kelompok',
                'actual_topic' => 'Presentasi proyek kelompok dan umpan balik capaian pembelajaran pertemuan kedua.',
                'notes' => 'Sesi selesai dilaksanakan tepat waktu dan siap untuk presensi dosen.',
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => ['present', 'present', 'present', 'present', 'absent'],
            ],

            // Tomorrow & upcoming scheduled sessions (Class 0 sessions 6-8 include unset rooms for Edit Massal testing)
            [
                'class_index' => 0,
                'session_number' => 6,
                'session_date' => $tomorrow,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => null,
                'location' => null,
                'planned_topic' => 'Pendalaman Metode Penelitian dan Latihan Terstruktur',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 0,
                'session_number' => 7,
                'session_date' => $nextWeek,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => null,
                'location' => null,
                'planned_topic' => 'Simulasi Pemecahan Masalah Berbasis Kasus Industri',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 0,
                'session_number' => 8,
                'session_date' => $twoWeeksAhead,
                'start_time' => '08:40',
                'end_time' => '10:20',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 0,
                'location' => 'Gedung Utama Lt. 1',
                'planned_topic' => 'Review Pra-UTS dan Presentasi Ringkas',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 1,
                'session_number' => 3,
                'session_date' => $tomorrow,
                'start_time' => '10:00',
                'end_time' => '11:40',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
                'room_index' => 1,
                'location' => 'Gedung Utama Lt. 2',
                'planned_topic' => 'Workshop Pemecahan Masalah Berbasis Kasus',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
            [
                'class_index' => 2,
                'session_number' => 3,
                'session_date' => $tomorrow,
                'start_time' => '13:00',
                'end_time' => '14:40',
                'status' => LectureClassSession::STATUS_SCHEDULED,
                'learning_method' => LectureClass::LEARNING_METHOD_HYBRID,
                'room_index' => 2,
                'location' => 'Ruang Hybrid & LMS Kampus',
                'planned_topic' => 'Evaluasi Kemajuan Proyek dan Umpan Balik Dosen',
                'actual_topic' => null,
                'notes' => null,
                'seed_substitute' => false,
                'lecturer_attendance_status' => null,
                'student_statuses' => [],
            ],
        ];

        $classCount = $classes->count();
        $roomCount = $rooms->count();

        foreach ($blueprints as $blueprint) {
            /** @var LectureClass $class */
            $class = $classes->get($blueprint['class_index'] % $classCount);
            $assignedEmployees = $class->lecturers
                ->map(static fn ($item): ?Employee => $item->employee)
                ->filter()
                ->values();

            if ($assignedEmployees->isEmpty()) {
                $assignedEmployees = collect([$fallbackEmployees->get($blueprint['class_index'] % $fallbackEmployees->count())]);
            }

            /** @var Employee $leadEmployee */
            $leadEmployee = $assignedEmployees->first();

            $room = $blueprint['room_index'] !== null && $roomCount > 0
                ? $rooms->get($blueprint['room_index'] % $roomCount)
                : null;

            $isStarted = $blueprint['status'] === LectureClassSession::STATUS_STARTED;
            $isCompleted = $blueprint['status'] === LectureClassSession::STATUS_COMPLETED;
            $hasActualTopic = filled($blueprint['actual_topic']);

            $session = LectureClassSession::query()->updateOrCreate(
                [
                    'lecture_class_id' => $class->getKey(),
                    'session_number' => $blueprint['session_number'],
                    'group_number' => 1,
                ],
                [
                    'session_date' => $blueprint['session_date'],
                    'start_time' => $blueprint['start_time'],
                    'end_time' => $blueprint['end_time'],
                    'meeting_type_id' => $kuliahType?->getKey(),
                    'learning_method' => $blueprint['learning_method'],
                    'room_id' => $room?->getKey(),
                    'credits' => $class->effective_credits > 0 ? $class->effective_credits : 2.00,
                    'location' => $blueprint['location'],
                    'planned_topic' => $blueprint['planned_topic'],
                    'actual_topic' => $blueprint['actual_topic'],
                    'notes' => $blueprint['notes'],
                    'topic_filled_by_employee_id' => $hasActualTopic ? $leadEmployee->getKey() : null,
                    'topic_filled_by_user_id' => $hasActualTopic ? $leadEmployee->user_id : null,
                    'topic_filled_at' => $hasActualTopic ? now() : null,
                    'started_at' => ($isStarted || $isCompleted) ? now()->subHour() : null,
                    'completed_at' => $isCompleted ? now() : null,
                    'status' => $blueprint['status'],
                    'completion_source' => $isCompleted ? LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL : null,
                ],
            );

            $assignedIds = [];

            foreach ($assignedEmployees as $emp) {
                $assignedIds[] = (int) $emp->getKey();
                $attStatus = $blueprint['lecturer_attendance_status'];

                $session->sessionLecturers()->updateOrCreate(
                    ['employee_id' => $emp->getKey()],
                    [
                        'is_substitute' => false,
                        'attendance_status' => $attStatus,
                        'attendance_recorded_at' => $attStatus !== null ? now() : null,
                    ],
                );
            }

            if ($blueprint['seed_substitute']) {
                $substitute = $fallbackEmployees->first(
                    static fn (Employee $candidate): bool => ! in_array((int) $candidate->getKey(), $assignedIds, true),
                );

                if ($substitute instanceof Employee) {
                    $session->sessionLecturers()->updateOrCreate(
                        ['employee_id' => $substitute->getKey()],
                        [
                            'is_substitute' => true,
                            'attendance_status' => null,
                            'attendance_recorded_at' => null,
                        ],
                    );
                }
            }

            $studentStatuses = $blueprint['student_statuses'];
            if ($studentStatuses !== []) {
                foreach ($dummyStudents as $studentIdx => $student) {
                    $statusVal = $studentStatuses[$studentIdx] ?? null;

                    LectureClassSessionStudentAttendance::query()->updateOrCreate(
                        [
                            'lecture_class_session_id' => $session->getKey(),
                            'student_nim' => $student['nim'],
                        ],
                        [
                            'student_id' => null,
                            'student_name' => $student['name'],
                            'status' => $statusVal,
                            'notes' => $statusVal === 'excused'
                                ? 'Izin kegiatan kemahasiswaan'
                                : ($statusVal === 'sick' ? 'Surat keterangan sakit' : null),
                            'recorded_at' => $statusVal !== null ? now() : null,
                        ],
                    );
                }
            }

            $service->recalculateSessionAttendanceFlags($session);
        }
    }
}
