<?php

namespace Database\Seeders;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassExam;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionImpression;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefMeetingType;
use App\Services\Academic\LectureClassAttendanceService;
use App\Services\Academic\LectureClassExamService;
use App\Services\Academic\LectureSessionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent seeder for SIM Akademik Perkuliahan > Data Kelas > Jadwal & Presensi
 * (list-jadwal) and Kelas Kuliah > Jadwal Perkuliahan / Presensi Kelas.
 *
 * Guarantees that EVERY seeded LectureClass (including 1A, 1B, etc.) receives:
 * - At least 8 dated sessions (sessions 1-4 completed with HTML planned/actual topics,
 *   sessions 5-8 scheduled with planned topics),
 * - Multi-day sessions around now() (yesterday, today, tomorrow) so list-jadwal is rich,
 * - Assigned session lecturers (including a substitute lecturer example),
 * - Realistic student attendance rows (including unvalidated is_valid=false samples on
 *   the first class so Validasi Presensi and Laporan Persentase Presensi Mahasiswa
 *   demonstrate both Valid and Tidak Valid counts immediately).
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
            ->with(['course', 'lecturers.employee', 'weeklySchedules', 'enrollments.student'])
            ->orderBy('id')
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

        $sessionService = app(LectureSessionService::class);
        $attendanceService = app(LectureClassAttendanceService::class);

        $fallbackDummyStudents = [
            ['student_id' => null, 'nim' => '202601001', 'name' => 'Ahmad Fauzi'],
            ['student_id' => null, 'nim' => '202601002', 'name' => 'Siti Rahmawati'],
            ['student_id' => null, 'nim' => '202601003', 'name' => 'Budi Santoso'],
            ['student_id' => null, 'nim' => '202601004', 'name' => 'Dewi Kartika'],
            ['student_id' => null, 'nim' => '202601005', 'name' => 'Rizky Pratama'],
            ['student_id' => null, 'nim' => '202601006', 'name' => 'Putri Wulandari'],
        ];

        $topicTemplates = [
            1 => [
                'planned' => '<p>Kontrak Kuliah dan Pengantar Ruang Lingkup Mata Kuliah</p>',
                'actual' => '<p>Penyampaian kontrak belajar, RPS, serta diskusi pemetaan capaian pembelajaran semester.</p>',
                'notes' => 'Pertemuan pertama terlaksana sesuai jadwal.',
            ],
            2 => [
                'planned' => '<p>Landasan Teori dan Kerangka Berpikir Ilmiah</p>',
                'actual' => '<p>Pemaparan landasan teori utama disertai contoh implementasi kasus terkini.</p>',
                'notes' => 'Sesi diskusi berlangsung aktif dan interaktif.',
            ],
            3 => [
                'planned' => '<p>Analisis Kasus Terstruktur dan Pembentukan Kelompok</p>',
                'actual' => '<p>Pembahasan studi kasus lapangan secara berkelompok dan penentuan topik tugas.</p>',
                'notes' => 'Seluruh kelompok memaparkan hasil identifikasi masalah.',
            ],
            4 => [
                'planned' => '<p>Evaluasi Pemahaman Konsep dan Latihan Analisis</p>',
                'actual' => '<p>Pelaksanaan kuis formatif dan pemberian umpan balik materi pekan 1 sampai 4.</p>',
                'notes' => 'Pertemuan selesai tepat waktu.',
            ],
            5 => [
                'planned' => '<p>Pendalaman Metode Analisis dan Implementasi Lanjutan</p>',
                'actual' => null,
                'notes' => null,
            ],
            6 => [
                'planned' => '<p>Workshop Pemecahan Masalah Berbasis Kasus Industri</p>',
                'actual' => null,
                'notes' => null,
            ],
            7 => [
                'planned' => '<p>Presentasi Kemajuan Proyek dan Umpan Balik Dosen</p>',
                'actual' => null,
                'notes' => null,
            ],
            8 => [
                'planned' => '<p>Review Materi Pra-UTS dan Persiapan Evaluasi Tengah Semester</p>',
                'actual' => null,
                'notes' => null,
            ],
        ];

        $yesterday = now()->subDay()->toDateString();
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $roomCount = $rooms->count();

        // Today schedule presets so /academic/list-jadwal has rich varied statuses for today
        $todaySlotOverrides = [
            0 => ['session_number' => 5, 'start_time' => '08:40', 'end_time' => '10:20', 'status' => LectureClassSession::STATUS_SCHEDULED, 'substitute' => false],
            1 => ['session_number' => 5, 'start_time' => '09:30', 'end_time' => '12:00', 'status' => LectureClassSession::STATUS_SCHEDULED, 'substitute' => true],
            2 => ['session_number' => 5, 'start_time' => '10:00', 'end_time' => '11:40', 'status' => LectureClassSession::STATUS_SCHEDULED, 'substitute' => false],
            3 => ['session_number' => 5, 'start_time' => '12:00', 'end_time' => '13:40', 'status' => LectureClassSession::STATUS_SCHEDULED, 'substitute' => false],
            4 => ['session_number' => 5, 'start_time' => '13:40', 'end_time' => '15:20', 'status' => LectureClassSession::STATUS_STARTED, 'substitute' => false],
            5 => ['session_number' => 4, 'start_time' => '15:30', 'end_time' => '17:10', 'status' => LectureClassSession::STATUS_COMPLETED, 'substitute' => false],
        ];

        foreach ($classes as $classIndex => $class) {
            $assignedEmployees = $class->lecturers
                ->map(static fn ($item): ?Employee => $item->employee)
                ->filter()
                ->values();

            if ($assignedEmployees->isEmpty()) {
                $assignedEmployees = collect([$fallbackEmployees->get($classIndex % $fallbackEmployees->count())]);
            }

            /** @var Employee $leadEmployee */
            $leadEmployee = $assignedEmployees->first();

            $firstSchedule = $class->weeklySchedules->first();
            $defaultStart = $firstSchedule !== null ? substr((string) $firstSchedule->start_time, 0, 5) : '08:40';
            $defaultEnd = $firstSchedule !== null ? substr((string) $firstSchedule->end_time, 0, 5) : '10:20';
            $defaultMethod = (string) ($firstSchedule?->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE);
            $defaultRoom = $firstSchedule?->room_id !== null
                ? $rooms->firstWhere('id', (int) $firstSchedule->room_id)
                : ($defaultMethod !== LectureClass::LEARNING_METHOD_ONLINE && $roomCount > 0
                    ? $rooms->get($classIndex % $roomCount)
                    : null);

            $enrolledStudents = $class->enrollments
                ->sortBy(static fn (LectureClassEnrollment $item): string => (string) $item->student_nim)
                ->values()
                ->map(static fn (LectureClassEnrollment $item): array => [
                    'student_id' => $item->student_id !== null ? (int) $item->student_id : null,
                    'nim' => (string) ($item->student_nim ?: $item->student?->nim ?: '-'),
                    'name' => (string) ($item->student_name ?: $item->student?->full_name ?: '-'),
                ])
                ->all();

            if ($enrolledStudents === []) {
                $enrolledStudents = $fallbackDummyStudents;
            }

            // Build 8 dated sessions per class: sessions 1..4 completed, sessions 5..8 scheduled (with today/tomorrow accents)
            $sessionDates = [
                1 => now()->subDays(21)->toDateString(),
                2 => now()->subDays(14)->toDateString(),
                3 => now()->subDays(7)->toDateString(),
                4 => $yesterday,
                5 => $today,
                6 => $tomorrow,
                7 => now()->addDays(7)->toDateString(),
                8 => now()->addDays(14)->toDateString(),
            ];

            $override = $todaySlotOverrides[$classIndex] ?? null;

            for ($sessionNo = 1; $sessionNo <= 8; $sessionNo++) {
                $template = $topicTemplates[$sessionNo];
                $sessionDate = $sessionDates[$sessionNo];
                $startTime = $defaultStart;
                $endTime = $defaultEnd;
                $status = $sessionNo <= 4
                    ? LectureClassSession::STATUS_COMPLETED
                    : LectureClassSession::STATUS_SCHEDULED;
                $seedSubstitute = false;

                if ($override !== null && $override['session_number'] === $sessionNo) {
                    $sessionDate = $today;
                    $startTime = $override['start_time'];
                    $endTime = $override['end_time'];
                    $status = $override['status'];
                    $seedSubstitute = (bool) $override['substitute'];
                }

                $isStarted = $status === LectureClassSession::STATUS_STARTED;
                $isCompleted = $status === LectureClassSession::STATUS_COMPLETED;

                // Keep 2 upcoming sessions on class 0 with unset room for Edit Massal testing
                $roomId = ($classIndex === 0 && in_array($sessionNo, [6, 7], true))
                    ? null
                    : ($defaultMethod === LectureClass::LEARNING_METHOD_ONLINE ? null : $defaultRoom?->getKey());

                $roomNotes = $roomId !== null
                    ? sprintf('Gedung Perkuliahan Lt. %d', ($classIndex % 3) + 1)
                    : ($defaultMethod === LectureClass::LEARNING_METHOD_ONLINE ? 'Kelas Daring Sinkron' : null);

                $actualTopic = $isCompleted
                    ? ($template['actual'] ?? '<p>Penyampaian materi perkuliahan dan diskusi kelas terlaksana sesuai rencana.</p>')
                    : null;

                $session = LectureClassSession::query()->updateOrCreate(
                    [
                        'lecture_class_id' => $class->getKey(),
                        'session_number' => $sessionNo,
                        'group_number' => 1,
                    ],
                    [
                        'session_date' => $sessionDate,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'meeting_type_id' => $kuliahType?->getKey(),
                        'learning_method' => $defaultMethod,
                        'room_id' => $roomId,
                        'room_notes' => $roomNotes,
                        'credits' => $class->effective_credits > 0 ? $class->effective_credits : 2.00,
                        'location' => $roomNotes,
                        'planned_topic' => $template['planned'],
                        'actual_topic' => $actualTopic,
                        'notes' => $isCompleted ? $template['notes'] : null,
                        'topic_filled_by_employee_id' => $actualTopic !== null ? $leadEmployee->getKey() : null,
                        'topic_filled_by_user_id' => $actualTopic !== null ? $leadEmployee->user_id : null,
                        'topic_filled_at' => $actualTopic !== null ? now() : null,
                        'started_at' => ($isStarted || $isCompleted) ? now()->subHour() : null,
                        'completed_at' => $isCompleted ? now() : null,
                        'status' => $status,
                        'completion_source' => $isCompleted ? LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL : null,
                    ],
                );

                // Leave class 5 session 4 lecturer attendance empty so bulk Presensi Dosen has an unrecorded target
                $lecturerAttendanceStatus = ($isCompleted || $isStarted)
                    && ! ($classIndex === 5 && $sessionNo === 4)
                    ? LectureClassSessionLecturer::STATUS_PRESENT
                    : null;

                $assignedIds = [];
                foreach ($assignedEmployees as $emp) {
                    $assignedIds[] = (int) $emp->getKey();

                    $session->sessionLecturers()->updateOrCreate(
                        ['employee_id' => $emp->getKey()],
                        [
                            'is_substitute' => false,
                            'attendance_status' => $lecturerAttendanceStatus,
                            'attendance_recorded_at' => $lecturerAttendanceStatus !== null ? now() : null,
                        ],
                    );
                }

                if ($seedSubstitute) {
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

                // Seed student attendance rows on completed & started sessions
                if ($isCompleted || $isStarted) {
                    foreach ($enrolledStudents as $studentIdx => $student) {
                        // On class 0, leave the last student (index 5) unrecorded so Validasi Presensi shows Gagal: 1
                        if ($classIndex === 0 && $studentIdx === 5) {
                            continue;
                        }

                        $statusVal = $this->resolveSeededStudentStatus($classIndex, $sessionNo, $studentIdx);

                        // On class 0 sessions 1-2, mark 2 rows as is_valid = false to showcase Valid vs Tidak Valid
                        $isValid = ! ($classIndex === 0 && $sessionNo <= 2 && in_array($studentIdx, [3, 4], true));

                        $notesVal = match ($statusVal) {
                            LectureClassSessionStudentAttendance::STATUS_EXCUSED => 'Izin kegiatan kemahasiswaan',
                            LectureClassSessionStudentAttendance::STATUS_SICK => 'Surat keterangan sakit',
                            default => null,
                        };

                        LectureClassSessionStudentAttendance::query()->updateOrCreate(
                            [
                                'lecture_class_session_id' => $session->getKey(),
                                'student_nim' => $student['nim'],
                            ],
                            [
                                'student_id' => $student['student_id'],
                                'student_name' => $student['name'],
                                'status' => $statusVal,
                                'notes' => $notesVal,
                                'is_valid' => $isValid,
                                'validated_at' => $isValid ? now() : null,
                                'recorded_at' => now(),
                            ],
                        );
                    }
                }

                $sessionService->recalculateSessionAttendanceFlags($session);
            }

            // Sync enrollment attended_sessions_count and attendance_pct for every class
            $attendanceService->syncClassEnrollmentAttendanceStats($class);

            // Seed 3 sample student impressions on completed sessions of the first class
            if ($classIndex === 0 && Schema::hasTable('lecture_class_session_impressions')) {
                $classEnrollments = $class->enrollments()->orderBy('student_nim')->get()->values();
                $completedSessions = $class->sessions()
                    ->where('status', LectureClassSession::STATUS_COMPLETED)
                    ->orderBy('session_number')
                    ->take(2)
                    ->get();

                $sampleImpressions = [
                    'Penyampaian materi sangat jelas dan disertai contoh kasus yang mudah dipahami.',
                    'Diskusi kelas berlangsung interaktif sehingga membantu memahami konsep inti.',
                    'Penjelasan terstruktur dengan baik, semoga ditambah latihan studi kasus pada pertemuan berikutnya.',
                ];

                foreach ($completedSessions as $sessionIdx => $completedSession) {
                    foreach ($sampleImpressions as $idx => $impressionText) {
                        /** @var LectureClassEnrollment|null $targetEnrollment */
                        $targetEnrollment = $classEnrollments->get($idx);

                        if (! $targetEnrollment instanceof LectureClassEnrollment) {
                            continue;
                        }

                        LectureClassSessionImpression::query()->updateOrCreate(
                            [
                                'lecture_class_session_id' => $completedSession->getKey(),
                                'lecture_class_enrollment_id' => $targetEnrollment->getKey(),
                            ],
                            [
                                'impression' => $sessionIdx === 0
                                    ? $impressionText
                                    : 'Materi pertemuan ini mudah diikuti dan relevan dengan capaian pembelajaran.',
                                'submitted_at' => now()->subDays(7 - $sessionIdx),
                            ],
                        );
                    }
                }
            }

            // Keep class 0 Jadwal Ujian empty (Data kosong) and seed 1 sample UTS exam with 2 supervisors on class 1
            if ($classIndex === 1 && Schema::hasTable('lecture_class_exams')) {
                $examRoom = $rooms->get(0);
                $supervisor1 = $assignedEmployees->get(0) ?? $fallbackEmployees->get(0);
                $supervisor2 = $fallbackEmployees->first(
                    static fn (Employee $candidate): bool => (int) $candidate->getKey() !== (int) $supervisor1?->getKey(),
                );

                $exam = LectureClassExam::query()->updateOrCreate(
                    [
                        'lecture_class_id' => $class->getKey(),
                        'exam_type' => LectureClassExam::TYPE_UTS,
                        'group_number' => 1,
                    ],
                    [
                        'exam_date' => now()->addDays(21)->toDateString(),
                        'start_time' => '08:00',
                        'end_time' => '09:40',
                        'room_id' => $examRoom?->getKey(),
                    ],
                );

                $supervisorSync = [];
                $order = 1;
                foreach (array_filter([$supervisor1, $supervisor2]) as $sup) {
                    $supervisorSync[(int) $sup->getKey()] = ['sort_order' => $order++];
                }
                if ($supervisorSync !== []) {
                    $exam->supervisors()->sync($supervisorSync);
                }

                if ($exam->participants()->count() === 0 && $class->enrollments()->exists()) {
                    app(LectureClassExamService::class)->generateExamParticipants($class, 'nim');
                }
            }

            // Seed 1 sample today-dated practicum exam on class 2 so Monitoring Ruang displays
            // both blue Perkuliahan and amber Ujian Kelas blocks immediately on load
            if ($classIndex === 2 && Schema::hasTable('lecture_class_exams')) {
                $todayExamRoom = $rooms->get(2) ?? $rooms->get(0);
                $todaySupervisor = $assignedEmployees->get(0) ?? $fallbackEmployees->get(0);

                if ($todayExamRoom instanceof RefClassroom) {
                    $todayExam = LectureClassExam::query()->updateOrCreate(
                        [
                            'lecture_class_id' => $class->getKey(),
                            'exam_type' => LectureClassExam::TYPE_PRACTICUM,
                            'group_number' => 1,
                        ],
                        [
                            'exam_date' => $today,
                            'start_time' => '14:00',
                            'end_time' => '15:30',
                            'room_id' => $todayExamRoom->getKey(),
                        ],
                    );

                    if ($todaySupervisor instanceof Employee) {
                        $todayExam->supervisors()->sync([
                            (int) $todaySupervisor->getKey() => ['sort_order' => 1],
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Deterministic realistic attendance status distribution per class, session, and student index.
     */
    private function resolveSeededStudentStatus(int $classIndex, int $sessionNo, int $studentIdx): string
    {
        if ($studentIdx === 4 && $sessionNo === 1) {
            return LectureClassSessionStudentAttendance::STATUS_EXCUSED;
        }

        if ($studentIdx === 3 && $sessionNo === 2) {
            return LectureClassSessionStudentAttendance::STATUS_SICK;
        }

        if ($studentIdx === 4 && $sessionNo === 4 && $classIndex > 0) {
            return LectureClassSessionStudentAttendance::STATUS_ABSENT;
        }

        return LectureClassSessionStudentAttendance::STATUS_PRESENT;
    }
}
