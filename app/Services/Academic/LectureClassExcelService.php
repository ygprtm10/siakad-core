<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassBatchLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\StudyProgram;
use DateTimeImmutable;
use Generator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LectureClassExcelService
{
    // The Indonesian sheet and column names form a fixed exchange format in both locales.
    private const INPUT = 'Format Isian';

    private const SCHEDULE_HEADERS = [
        'Kode Prodi (Lihat Daftar Program Studi)',
        'Kurikulum (Lihat Daftar Kurikulum)',
        'Kode MK (Lihat Daftar MK Kurikulum)',
        'Nama Kelas (Lihat Daftar Nama Kelas)',
        'Sesi (Angka, contoh: 1)',
        'Tanggal (YYYY-MM-DD)',
        'Waktu Mulai HH:MM (Lihat Daftar Slot Waktu)',
        'Waktu Selesai HH:MM (Lihat Daftar Slot Waktu)',
        'Kelompok (Angka, contoh: 1)',
        'Jenis Pertemuan (Lihat Daftar Jenis Pertemuan)',
        'Metode Pembelajaran (Lihat Daftar Metode)',
        'Ruang Kuliah (Lihat Daftar Ruang, kondisional jika online)',
        'Jam Perkuliahan (Angka, kondisional PT Politeknik)',
        'NIP Pengajar (Lihat Daftar Dosen, pisahkan koma jika >1)',
    ];

    private const CLASS_HEADERS = [
        'Kode MK (Isian Lihat Daftar MK Kurikulum)',
        'Sistem Kuliah (Isian lihat Daftar Sistem Kuliah, Gunakan Pemisah Koma " , " Untuk Mendatakan Sebaran Sistem Kuliah)',
        'Nama Kelas (Isian)',
        'Kelas Mahasiswa (Akan Mengisi Pada Detail Kelas, Isian Lihat Daftar Kelas Mahasiswa)',
        'Sebaran Kelas Mahasiswa (Gunakan Pemisah Koma " , " Untuk Mendatakan Sebaran Kelas Mahasiswa, Isian Lihat Daftar Kelas Mahasiswa)',
        'Hari (Isian 1-7, 1 = Senin, dst)',
        'Jam Mulai (Lihat Daftar Slot Waktu)',
        'Jam Selesai (Lihat Daftar Slot Waktu)',
        'Ruangan (Lihat Daftar Ruangan)',
        'Kapasitas (Isian)',
        'Dosen Pengajar (Pilih dari daftar dosen, gunakan NIP, maksimal 1 dosen per kelas)',
        'Sebaran Prodi (Isian lihat Daftar Prodi, Gunakan Pemisah Koma " , " Untuk Mendatakan Sebaran Program Studi)',
    ];

    private const UPDATE_HEADERS = [
        'ID Kelas (Jangan Diubah)',
        'Kode MK (Jangan Diubah)',
        'Nama Mata Kuliah (Jangan Diubah)',
        'Nama Kelas',
        'Sistem Kuliah',
        'Kelas Mahasiswa',
        'Sebaran Kelas Mahasiswa',
        'Hari (1-7, 1=Senin)',
        'Jam Mulai (HH:MM)',
        'Jam Selesai (HH:MM)',
        'Ruangan',
        'Kapasitas',
        'Dosen Pengajar (NIP, maks. 1 dosen)',
        'Sebaran Prodi',
        'Jenis Kelas',
    ];

    private const CLASS_TYPE_MAP = [
        'case_method' => LectureClass::CLASS_TYPE_CASE_METHOD,
        'case method' => LectureClass::CLASS_TYPE_CASE_METHOD,
        'team_based_project' => LectureClass::CLASS_TYPE_TEAM_BASED_PROJECT,
        'team-based project' => LectureClass::CLASS_TYPE_TEAM_BASED_PROJECT,
        'team based project' => LectureClass::CLASS_TYPE_TEAM_BASED_PROJECT,
        'regular' => LectureClass::CLASS_TYPE_REGULAR,
        'reguler' => LectureClass::CLASS_TYPE_REGULAR,
    ];

    private const METHODS = ['offline', 'online', 'hybrid'];

    public function __construct(private readonly LectureClassBatchService $batch) {}

    public function downloadScheduleTemplate(int $academicPeriodId, int $studyProgramId, string $curriculumYear): StreamedResponse
    {
        $program = StudyProgram::query()->findOrFail($studyProgramId);
        $courses = $this->batch->activeCourses($studyProgramId, $curriculumYear);
        $classes = $this->batch->matchingClasses($academicPeriodId, $studyProgramId, $curriculumYear)
            ->with('course')->withMax('sessions', 'group_number')->orderBy('name')->get();

        $book = new Spreadsheet();
        $sheet = $this->sheet($book, self::INPUT, self::SCHEDULE_HEADERS, [[$program->code, $curriculumYear]], ['I', 'M', 'N']);
        $sheet->getStyle('A2:B2')->getNumberFormat()->setFormatCode('@');
        $this->sheet($book, 'Daftar Program Studi', ['Kode Prodi', 'Nama Program Studi'], [[$program->code, $program->name]]);
        $this->sheet($book, 'Daftar Kurikulum', ['Tahun Kurikulum'], [[$curriculumYear]]);
        $this->sheet($book, 'Daftar MK Kurikulum', ['Tahun Kurikulum', 'Kode MK', 'Nama MK', 'Semester'],
            $courses->map(fn ($item) => [$curriculumYear, $item->course->code, $item->course->name, $item->semester]));
        $this->sheet($book, 'Daftar Nama Kelas', ['Tahun Kurikulum', 'Kode MK', 'Nama Kelas', 'Jumlah Kelompok'],
            $classes->map(fn ($class) => [$curriculumYear, $class->course->code, $class->name, $class->sessions_max_group_number ?? 1]));
        $this->sheet($book, 'Daftar Jenis Pertemuan', ['Kode Jenis Pertemuan', 'Nama Jenis Pertemuan'],
            RefMeetingType::orderBy('code')->get()->map(fn ($type) => [$type->code, $type->name]));
        $this->sheet($book, 'Daftar Metode Pembelajaran', ['Kode', 'Nama Metode'], [[0, 'Offline'], [1, 'Online'], [2, 'Hybrid']]);
        $this->sheet($book, 'Daftar Ruang', ['ID Ruang', 'Nama Ruang'], $this->referenceRows(RefClassroom::class));
        $this->sheet($book, 'Daftar Dosen Pengajar', ['NIP', 'Nama Dosen'], $this->lecturerRows(true));
        $this->sheet($book, 'Daftar Slot Waktu', ['Waktu (HH:MM)'], array_map(fn ($slot) => [$slot], LectureClassService::timeSlotOptions()));

        return $this->download($book, 'template_import_jadwal_perkuliahan', $academicPeriodId);
    }

    public function downloadClassTemplate(int $academicPeriodId, int $studyProgramId, string $curriculumYear): StreamedResponse
    {
        StudyProgram::query()->findOrFail($studyProgramId);
        $courses = $this->batch->activeCourses($studyProgramId, $curriculumYear);
        $book = new Spreadsheet();
        $this->sheet($book, self::INPUT, self::CLASS_HEADERS, [], ['D', 'E', 'F', 'G', 'H', 'I', 'K', 'L']);
        $this->sheet($book, 'Daftar MK Kurikulum', ['Semester', 'Kode MK', 'Nama MK', 'SKS'],
            $courses->map(fn ($item) => [$item->semester, $item->course->code, $item->course->name, $item->course->credits ?: $item->course->total_credits]));
        $this->sheet($book, 'Daftar Sistem Kuliah', ['ID Sistem Kuliah', 'Nama Sistem Kuliah'], $this->referenceRows(RefLearningSystem::class));
        $this->sheet($book, 'Daftar Kelas Mahasiswa', ['ID Kelas Mahasiswa', 'Nama Kelas Mahasiswa'], $this->referenceRows(RefClassSection::class));
        $this->sheet($book, 'Daftar Ruangan', ['ID Ruang', 'Nama Ruang'], $this->referenceRows(RefClassroom::class));
        $slots = array_values(LectureClassService::timeSlotOptions());
        $this->sheet($book, 'Daftar Slot Waktu', ['ID Slot', 'Waktu'], array_map(fn ($index) => [$index + 1, $slots[$index]], array_keys($slots)));
        $this->sheet($book, 'Data Prodi Aktif', ['Id Unit', 'Nama Prodi'], StudyProgram::where('is_active', true)
            ->orderBy('code')->get()->map(fn ($program) => [$program->id, $program->formatted_name]));
        $this->sheet($book, 'Daftar Dosen', ['NIP Dosen', 'Nama Dosen'], $this->lecturerRows(false));

        return $this->download($book, 'template_import_kelas', $academicPeriodId);
    }

    /**
     * Stream an .xlsx export of classes with enrolled_count = 0 for Update Kelas.
     */
    public function downloadUpdateClassExport(int $academicPeriodId, int $studyProgramId, string $curriculumYear): StreamedResponse
    {
        $period = AcademicPeriod::query()->findOrFail($academicPeriodId);
        $program = StudyProgram::query()->findOrFail($studyProgramId);

        $classes = $this->batch->matchingClasses($academicPeriodId, $studyProgramId, $curriculumYear)
            ->where('enrolled_count', 0)
            ->with([
                'course',
                'lecturers.employee',
                'weeklySchedules',
                'distributedLectureSystems',
                'distributedStudentClasses',
                'distributedStudyPrograms',
            ])
            ->get()
            ->sortBy(fn (LectureClass $class): string => sprintf('%s|%s', (string) ($class->course?->code ?? ''), (string) $class->name))
            ->values();

        $exportRows = $classes->map(function (LectureClass $class): array {
            $primarySchedule = $class->weeklySchedules->first();
            $systemIds = $class->distributedLectureSystems->isNotEmpty()
                ? $class->distributedLectureSystems->pluck('id')->implode(', ')
                : (string) $class->lecture_system_id;
            $sectionIds = $class->distributedStudentClasses->pluck('id')->implode(', ');
            $programCodes = $class->distributedStudyPrograms->pluck('code')->implode(', ');
            $lecturerNip = $class->lecturers->count() === 1
                ? (string) ($class->lecturers->first()?->employee?->nip ?? '')
                : '';

            $classTypeLabel = match ((string) $class->class_type) {
                LectureClass::CLASS_TYPE_TEAM_BASED_PROJECT => 'Team-Based Project',
                LectureClass::CLASS_TYPE_REGULAR => 'Reguler',
                default => 'Case Method',
            };

            return [
                (string) $class->getKey(),
                (string) ($class->course?->code ?? ''),
                (string) ($class->course?->name ?? ''),
                (string) $class->name,
                $systemIds,
                $class->student_class_id !== null ? (string) $class->student_class_id : '',
                $sectionIds,
                $primarySchedule !== null ? (string) $primarySchedule->day_of_week : '',
                $primarySchedule !== null ? substr((string) $primarySchedule->start_time, 0, 5) : '',
                $primarySchedule !== null ? substr((string) $primarySchedule->end_time, 0, 5) : '',
                $primarySchedule?->room_id !== null ? (string) $primarySchedule->room_id : '',
                (string) $class->capacity,
                $lecturerNip,
                $programCodes,
                $classTypeLabel,
            ];
        });

        $book = new Spreadsheet();
        $sheet = $this->sheet(
            $book,
            self::INPUT,
            self::UPDATE_HEADERS,
            $exportRows,
            ['F', 'G', 'H', 'I', 'J', 'K', 'M', 'N', 'O'],
            ['A', 'B', 'C'],
        );
        $lastRow = max(2, $exportRows->count() + 1);
        $sheet->getStyle("A2:C{$lastRow}")->getNumberFormat()->setFormatCode('@');

        $this->sheet($book, 'Daftar Sistem Kuliah', ['ID Sistem Kuliah', 'Nama Sistem Kuliah'], $this->referenceRows(RefLearningSystem::class));
        $this->sheet($book, 'Daftar Kelas Mahasiswa', ['ID Kelas Mahasiswa', 'Nama Kelas Mahasiswa'], $this->referenceRows(RefClassSection::class));
        $this->sheet($book, 'Daftar Ruangan', ['ID Ruang', 'Nama Ruang'], $this->referenceRows(RefClassroom::class));
        $slots = array_values(LectureClassService::timeSlotOptions());
        $this->sheet($book, 'Daftar Slot Waktu', ['ID Slot', 'Waktu'], array_map(fn ($index) => [$index + 1, $slots[$index]], array_keys($slots)));
        $this->sheet($book, 'Data Prodi Aktif', ['Id Unit', 'Nama Prodi'], StudyProgram::where('is_active', true)
            ->orderBy('code')->get()->map(fn ($item) => [$item->id, $item->formatted_name]));
        $this->sheet($book, 'Daftar Dosen', ['NIP Dosen', 'Nama Dosen'], $this->lecturerRows(false));

        $safePeriod = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $period->code);
        $safeProgram = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $program->code);
        $safeYear = preg_replace('/[^A-Za-z0-9_-]/', '_', $curriculumYear);

        return $this->downloadFile($book, "update_kelas_{$safePeriod}_{$safeProgram}_{$safeYear}.xlsx");
    }

    /**
     * Parse an uploaded Update Kelas Excel file and update editable fields for classes
     * with enrolled_count = 0 matched strictly by ID Kelas within the selected scope.
     *
     * @return array{updated: int, skipped: int, errors: list<string>}
     */
    public function updateClassesFromExcel(int $academicPeriodId, int $studyProgramId, string $curriculumYear, string $absolutePath): array
    {
        StudyProgram::query()->where('is_active', true)->findOrFail($studyProgramId);
        $references = $this->references(false);
        $references['system_names'] = $this->index(RefLearningSystem::all(), ['id', 'code', 'name']);
        $updated = 0;
        $errors = [];

        try {
            foreach ($this->rows($absolutePath, false, 'O') as $number => $row) {
                try {
                    DB::transaction(function () use ($academicPeriodId, $studyProgramId, $curriculumYear, $row, $references, &$errors, $number): void {
                        [$idRaw, $courseCode, $courseName, $name, $systems, $section, $sections, $day, $start, $end, $room, $capacity, $lecturers, $programs, $classTypeRaw] = $row;
                        $this->ensure(ctype_digit($idRaw) && (int) $idRaw > 0, 'update_id_error');

                        $class = $this->batch->matchingClasses($academicPeriodId, $studyProgramId, $curriculumYear)
                            ->with('course')
                            ->whereKey((int) $idRaw)
                            ->lockForUpdate()
                            ->first();
                        $this->ensure($class !== null, 'update_not_found');
                        $this->batch->authorizeUpdate($class);
                        $this->ensure((int) $class->enrolled_count === 0, 'update_has_enrolled');

                        $actualCourseCode = strtoupper(trim((string) ($class->course?->code ?? '')));
                        $this->ensure($courseCode !== '' && strtoupper($courseCode) === $actualCourseCode, 'update_course_locked');
                        $this->ensure($name !== '' && mb_strlen($name) <= 50, 'name_error');

                        $duplicate = $this->batch->matchingClasses($academicPeriodId, $studyProgramId, $curriculumYear)
                            ->where('course_id', $class->course_id)
                            ->where('name', $name)
                            ->whereKeyNot($class->getKey())
                            ->lockForUpdate()
                            ->exists();
                        $this->ensure(! $duplicate, 'duplicate');

                        $systemIds = $this->ids($systems, $references['system_names'], 'system_error');
                        $this->ensure($systemIds !== [], 'system_error');

                        $resolvedClassType = (string) $class->class_type;
                        if ($classTypeRaw !== '') {
                            $lookupType = mb_strtolower($classTypeRaw);
                            $this->ensure(array_key_exists($lookupType, self::CLASS_TYPE_MAP), 'class_type_error');
                            $resolvedClassType = self::CLASS_TYPE_MAP[$lookupType];
                        }

                        $teacherCodes = $this->tokens($lecturers);
                        $this->ensure(! in_array('', $teacherCodes, true), 'employee_error');
                        $isMultiTeacher = count($teacherCodes) > 1;

                        $class->update([
                            'name' => $name,
                            'lecture_system_id' => $systemIds[0],
                            'student_class_id' => $section === '' ? null : $this->id($section, $references['sections'], 'section_error'),
                            'capacity' => $this->positiveNumber($capacity, 'capacity_error'),
                            'class_type' => $resolvedClassType,
                            'teaching_method' => $isMultiTeacher
                                ? LectureClass::TEACHING_METHOD_TEAM
                                : ($lecturers !== '' ? LectureClass::TEACHING_METHOD_SINGLE : $class->teaching_method),
                        ]);

                        $class->distributedLectureSystems()->sync($systemIds);

                        if ($sections !== '') {
                            $class->distributedStudentClasses()->sync($this->ids($sections, $references['sections'], 'section_error'));
                        }

                        if ($programs !== '') {
                            $class->distributedStudyPrograms()->sync($this->ids($programs, $references['programs'], 'program_error'));
                        }

                        if ($day !== '' || $start !== '' || $end !== '' || $room !== '') {
                            $this->ensure((bool) preg_match('/^[1-7]$/', $day), 'day_error');
                            [$start, $end] = $this->times($start, $end, true);
                            $class->weeklySchedules()->updateOrCreate(['sort_order' => 1], [
                                'day_of_week' => (int) $day,
                                'start_time' => $start,
                                'end_time' => $end,
                                'room_id' => $room === '' ? null : $this->id($room, $references['rooms'], 'room_error'),
                            ]);
                        }

                        if ($isMultiTeacher) {
                            $errors[] = __('class_batch.row_error', [
                                'number' => $number,
                                'reason' => __('class_batch.update_team_note'),
                            ]);
                        } elseif ($lecturers !== '') {
                            $employeeId = $this->id($lecturers, $references['employees'], 'employee_error');
                            $class->lecturers()->delete();
                            $class->lecturers()->create([
                                'employee_id' => $employeeId,
                                'is_primary' => true,
                                'sort_order' => 1,
                            ]);
                        }
                    });
                    $updated++;
                } catch (Throwable $exception) {
                    $errors[] = $this->rowError($number, $exception);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
            $errors[] = __('class_batch.file_error');
        }

        $skipped = count(array_filter(
            $errors,
            static fn (string $message): bool => ! str_contains($message, __('class_batch.update_team_note')),
        ));

        return [
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    private function referenceRows(string $model): Collection
    {
        return $model::orderBy('code')->get()->map(fn ($item) => [$item->id, $item->name]);
    }

    private function lecturerRows(bool $allowNidn): Collection
    {
        return Employee::withoutUnitScope()->where('is_active', true)->orderBy('full_name')->get()
            ->map(fn ($employee) => [$employee->nip ?: ($allowNidn ? $employee->nidn : null), $employee->full_name_with_titles])
            ->filter(fn ($row) => filled($row[0]));
    }

    private function sheet(Spreadsheet $book, string $title, array $headers, iterable $rows, array $optional = [], array $locked = []): Worksheet
    {
        $sheet = ($title === self::INPUT ? $book->getActiveSheet() : $book->createSheet())->setTitle($title);
        $sheet->freezePane('A2');
        $sheet->getRowDimension(1)->setRowHeight($title === self::INPUT ? 95 : 35);
        foreach ($headers as $offset => $header) {
            $column = Coordinate::stringFromColumnIndex($offset + 1);
            $sheet->setCellValue($column.'1', $header);
            $sheet->getColumnDimension($column)->setWidth(min(42, max(22, strlen($header) + 4)));
            $style = $sheet->getStyle($column.'1');
            $style->getFont()->setBold(true)->getColor()->setRGB('000000');
            $style->getAlignment()->setWrapText(true)->setVertical('center');
            $fillColor = in_array($column, $locked, true)
                ? 'D9D9D9'
                : (in_array($column, $optional, true) ? 'FEBF00' : '92D050');
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()
                ->setRGB($fillColor);
        }

        $number = 1;
        foreach ($rows as $row) {
            $number++;
            foreach ($row as $offset => $value) {
                $sheet->setCellValueExplicit([$offset + 1, $number], (string) $value, DataType::TYPE_STRING);
            }
        }

        return $sheet;
    }

    private function download(Spreadsheet $book, string $prefix, int $periodId): StreamedResponse
    {
        $code = AcademicPeriod::findOrFail($periodId)->code;

        return $this->downloadFile($book, "{$prefix}_{$code}.xlsx");
    }

    private function downloadFile(Spreadsheet $book, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($book) {
            try {
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function importSchedules(int $academicPeriodId, int $studyProgramId, string $curriculumYear, string $absolutePath, ?int $userId): LectureClassBatchLog
    {
        $started = hrtime(true);
        $program = StudyProgram::query()->findOrFail($studyProgramId);
        $log = $this->batch->startLog(LectureClassBatchLog::IMPORT_SCHEDULE, $academicPeriodId, $studyProgramId, $curriculumYear, $userId);
        $errors = [];
        $success = 0;
        $aborted = false;

        try {
            $references = $this->references(true);
            foreach ($this->rows($absolutePath, true) as $number => $row) {
                try {
                    DB::transaction(function () use ($row, $program, $academicPeriodId, $curriculumYear, $references) {
                        [$code, $year, $course, $name, $session, $date, $start, $end, $group, $meeting, $method, $room, $hours, $lecturers] = $row;
                        $this->ensure($code === (string) $program->code && $year === $curriculumYear, 'scope_error');

                        $class = $this->batch->matchingClasses($academicPeriodId, $program->id, $curriculumYear)
                            ->whereHas('course', fn ($query) => $query->where('code', $course))
                            ->where('name', $name)->lockForUpdate()->first();
                        $this->ensure($class !== null, 'unknown_class');
                        $this->batch->authorizeUpdate($class);

                        [$start, $end] = $this->times($start, $end);
                        $method = self::METHODS[$method] ?? strtolower($method);
                        $this->ensure(in_array($method, self::METHODS, true), 'method_error');
                        $this->ensure($method === 'online' || $room !== '', 'room_error');
                        $ids = $this->ids($lecturers, $references['employees'], 'employee_error');

                        $record = $class->sessions()->updateOrCreate([
                            'session_number' => $this->positiveNumber($session, 'session_error'),
                            'group_number' => $group === '' ? 1 : $this->positiveNumber($group, 'group_error'),
                        ], [
                            'session_date' => $this->date($date),
                            'start_time' => $start, 'end_time' => $end,
                            'meeting_type_id' => $this->id($meeting, $references['meetings'], 'meeting_error'),
                            'learning_method' => $method,
                            'room_id' => $room === '' ? null : $this->id($room, $references['rooms'], 'room_error'),
                            'lecture_hours' => $hours === '' ? null : $this->positiveNumber($hours, 'hours_error'),
                        ]);
                        $record->lecturers()->sync($ids);
                    });
                    $success++;
                } catch (Throwable $exception) {
                    $errors[] = $this->rowError($number, $exception);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
            $errors[] = __('class_batch.file_error');
            $aborted = true;
        }

        $notes = $aborted ? __('class_batch.file_error') : __('class_batch.import_result', ['success' => $success, 'failed' => count($errors)]);

        return $this->batch->finishLog($log, $started, $success, 0, count($errors), $notes, $errors, $aborted);
    }

    public function importClasses(int $academicPeriodId, int $studyProgramId, string $curriculumYear, string $absolutePath): array
    {
        StudyProgram::query()->where('is_active', true)->findOrFail($studyProgramId);
        $courses = $this->batch->activeCourses($studyProgramId, $curriculumYear)->keyBy(fn ($item) => strtoupper($item->course->code));
        $dates = $this->batch->resolveMasterPeriodDates($academicPeriodId);
        $references = $this->references(false);
        $imported = $teamNotes = 0;
        $errors = [];

        try {
            foreach ($this->rows($absolutePath, false) as $number => $row) {
                try {
                    $team = DB::transaction(function () use ($academicPeriodId, $studyProgramId, $curriculumYear, $row, $references, $courses, $dates) {
                        [$code, $systems, $name, $section, $sections, $day, $start, $end, $room, $capacity, $lecturers, $programs] = $row;
                        $course = $courses->get(strtoupper($code));
                        $this->ensure($course !== null, 'course_error');
                        $this->ensure($name !== '' && mb_strlen($name) <= 50, 'name_error');
                        $systemIds = $this->ids($systems, $references['systems'], 'system_error');
                        $this->ensure($systemIds !== [], 'system_error');
                        $teacherCodes = $this->tokens($lecturers);
                        $this->ensure(! in_array('', $teacherCodes, true), 'employee_error');
                        $team = count($teacherCodes) > 1;

                        $duplicate = $this->batch->matchingClasses($academicPeriodId, $studyProgramId, $curriculumYear)
                            ->where('course_id', $course->course_id)->where('name', $name)->lockForUpdate()->first();
                        $this->ensure(! $duplicate, 'duplicate');

                        $class = LectureClass::create([
                            'ref_academic_period_id' => $academicPeriodId,
                            'study_program_id' => $studyProgramId,
                            'curriculum_year' => $curriculumYear,
                            'course_id' => $course->course_id,
                            'name' => $name,
                            'lecture_system_id' => $systemIds[0],
                            'student_class_id' => $section === '' ? null : $this->id($section, $references['sections'], 'section_error'),
                            'capacity' => $this->positiveNumber($capacity, 'capacity_error'),
                            'teaching_method' => $team ? LectureClass::TEACHING_METHOD_TEAM : LectureClass::TEACHING_METHOD_SINGLE,
                            'start_date' => $dates['start_date'], 'end_date' => $dates['end_date'],
                        ]);
                        $class->distributedLectureSystems()->sync($systemIds);
                        $class->distributedStudentClasses()->sync($this->ids($sections, $references['sections'], 'section_error'));
                        $class->distributedStudyPrograms()->sync($this->ids($programs, $references['programs'], 'program_error'));

                        if ($day !== '' || $start !== '' || $end !== '' || $room !== '') {
                            $this->ensure((bool) preg_match('/^[1-7]$/', $day), 'day_error');
                            [$start, $end] = $this->times($start, $end, true);
                            $class->weeklySchedules()->updateOrCreate(['sort_order' => 1], [
                                'day_of_week' => (int) $day, 'start_time' => $start, 'end_time' => $end,
                                'room_id' => $room === '' ? null : $this->id($room, $references['rooms'], 'room_error'),
                            ]);
                        }

                        if (! $team && $lecturers !== '') {
                            $class->lecturers()->create([
                                'employee_id' => $this->id($lecturers, $references['employees'], 'employee_error'),
                                'is_primary' => true,
                            ]);
                        }

                        return $team;
                    });
                    $teamNotes += (int) $team;
                    $imported++;
                } catch (Throwable $exception) {
                    $errors[] = $this->rowError($number, $exception);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
            $errors[] = __('class_batch.file_error');
        }

        return ['imported' => $imported, 'skipped' => count($errors), 'team_notes' => $teamNotes, 'errors' => $errors];
    }

    private function rows(string $path, bool $schedule, ?string $lastColumn = null): Generator
    {
        $type = IOFactory::identify($path, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
        $reader = IOFactory::createReader($type);
        $reader->setLoadSheetsOnly(self::INPUT);
        $reader->setReadEmptyCells(false);
        $reader->setReadDataOnly(true);
        $calendar = Date::getExcelCalendar();
        $book = $reader->load($path);

        try {
            $sheet = $book->getSheetByName(self::INPUT);
            $this->ensure($sheet !== null, 'file_error');
            Date::setExcelCalendar($book->getExcelCalendar());
            $last = $lastColumn ?? ($schedule ? 'N' : 'L');
            $lastRow = $sheet->getHighestDataRow();
            for ($number = 2; $number <= $lastRow; $number++) {
                $values = $sheet->rangeToArray("A{$number}:{$last}{$number}", '', false, false)[0];
                $values = array_map(fn ($value) => trim((string) $value), $values);
                if (! array_filter($values, 'strlen') || ($schedule && $number === 2 && ! array_filter(array_slice($values, 2), 'strlen'))) {
                    continue;
                }

                yield $number => $values;
            }
        } finally {
            Date::setExcelCalendar($calendar);
            $book->disconnectWorksheets();
        }
    }

    private function references(bool $schedule): array
    {
        $employees = Employee::withoutUnitScope()->where('is_active', true)->get(['id', 'nip', 'nidn']);
        $result = [
            'employees' => $this->index($employees, $schedule ? ['nip', 'nidn'] : ['nip']),
            'rooms' => $this->index(RefClassroom::all()),
        ];
        if ($schedule) {
            $result['meetings'] = $this->index(RefMeetingType::all(), ['code', 'name']);
        } else {
            $result['systems'] = $this->index(RefLearningSystem::all());
            $result['sections'] = $this->index(RefClassSection::all());
            $result['programs'] = $this->index(StudyProgram::where('is_active', true)->get());
        }

        return $result;
    }

    private function index(Collection $records, array $keys = ['id', 'code']): array
    {
        $index = [];
        foreach ($keys as $key) {
            foreach ($records as $record) {
                if (filled($record->$key)) {
                    $index[mb_strtolower(trim((string) $record->$key))] ??= $record->id;
                }
            }
        }

        return $index;
    }

    private function tokens(string $value): array
    {
        return $value === '' ? [] : array_map('trim', explode(',', $value));
    }

    private function id(string $value, array $index, string $error): int
    {
        return $index[mb_strtolower($value)] ?? throw new InvalidArgumentException(__('class_batch.'.$error));
    }

    private function ids(string $value, array $index, string $error): array
    {
        return array_unique(array_map(fn ($code) => $this->id($code, $index, $error), $this->tokens($value)));
    }

    private function positiveNumber(string $value, string $error): int
    {
        $this->ensure(ctype_digit($value) && (int) $value > 0 && (int) $value <= 65535, $error);

        return (int) $value;
    }

    private function date(string $value): string
    {
        if (is_numeric($value) && $value >= 1 && $value < 2958466) {
            $value = Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $this->ensure($date && $date->format('Y-m-d') === $value && $value >= '1000-01-01', 'date_error');

        return $value;
    }

    private function times(string $start, string $end, bool $allowSlots = false): array
    {
        $slots = array_values(LectureClassService::timeSlotOptions());
        $times = [];
        foreach ([$start, $end] as $value) {
            if (is_numeric($value) && $value >= 0 && $value < 1) {
                $minutes = (int) round((float) $value * 1440);
                $value = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            } elseif ($allowSlots && ctype_digit($value)) {
                $value = $slots[(int) $value - 1] ?? '';
            }

            $this->ensure((bool) preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value), 'time_error');
            $times[] = $value;
        }
        $this->ensure($times[0] < $times[1], 'time_error');

        return $times;
    }

    private function ensure(bool $valid, string $error): void
    {
        if (! $valid) {
            throw new InvalidArgumentException(__('class_batch.'.$error));
        }
    }

    private function rowError(int $number, Throwable $exception): string
    {
        if (! $exception instanceof InvalidArgumentException) {
            report($exception);
        }

        return __('class_batch.row_error', [
            'number' => $number,
            'reason' => $exception instanceof InvalidArgumentException ? $exception->getMessage() : __('class_batch.save_error'),
        ]);
    }
}
