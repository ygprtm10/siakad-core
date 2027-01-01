<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\AcademicReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated printable report controller serving HTML and DomPDF A4 outputs
 * for SIM Akademik Laporan > Laporan Manual and Laporan > Mahasiswa:
 * - GET /academic/rep-laporan-manual (academic.reports.manual)
 * - GET /academic/rep-absensi (academic.reports.attendance-sheet)
 * - GET /academic/rep-khsmahasiswa (academic.reports.khs)
 * - GET /academic/rep-krsmahasiswa (academic.reports.krs)
 * - GET /academic/rep-daftarmhs (academic.reports.student-list)
 */
class AcademicReportController extends Controller
{
    public function __construct(
        private readonly AcademicReportService $reportService,
        private readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Render Laporan > Laporan Manual > Cetak Laporan Manual (rep-laporan-manual).
     */
    public function manualReport(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'template_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildManualReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_laporan_manual', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Daftar Hadir (rep-absensi).
     */
    public function attendance(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'lecture_class_id' => ['nullable', 'integer'],
            'orientation' => ['nullable', 'in:landscape,portrait'],
            'per_page' => ['nullable', 'string', 'max:20'],
            'students_per_page' => ['nullable', 'string', 'max:20'],
            'use_approval' => ['nullable'],
            'show_signature' => ['nullable'],
            'print_date' => ['nullable', 'date'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAttendanceSheetData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_absensi', $report);
    }

    /**
     * Render Laporan > Mahasiswa > KHS (rep-khsmahasiswa).
     */
    public function khs(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'student_id' => ['nullable', 'integer'],
            'use_signature' => ['nullable'],
            'show_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildKhsReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_khsmahasiswa', $report);
    }

    /**
     * Render Laporan > Mahasiswa > KRS (rep-krsmahasiswa).
     */
    public function krs(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'student_id' => ['nullable', 'integer'],
            'use_signature' => ['nullable'],
            'show_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildKrsReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_krsmahasiswa', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Daftar Mahasiswa (rep-daftarmhs).
     */
    public function studentList(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'concentration' => ['nullable', 'string', 'max:150'],
            'entry_period_ids' => ['nullable', 'array', 'max:2'],
            'entry_period_ids.*' => ['integer'],
            'student_statuses' => ['nullable', 'array'],
            'lecture_system_ids' => ['nullable', 'array'],
            'class_groups' => ['nullable', 'array'],
            'admission_track_ids' => ['nullable', 'array'],
            'admission_wave_ids' => ['nullable', 'array'],
            'special_needs' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
            'semester_period_id' => ['nullable', 'integer'],
            'semester_status' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
            'use_signature' => ['nullable'],
            'use_approval' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentListReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_daftarmhs', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Mahasiswa Terancam DO (rep-terancamdo).
     */
    public function dropoutRisk(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'check_leave' => ['nullable'],
            'check_study_duration' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildDropoutRiskReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_terancamdo', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Transkrip Mahasiswa (rep-transkrip, single & multi-student).
     */
    public function transcript(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'yudisium_period_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'string', 'max:30'],
            'student_status' => ['nullable', 'string', 'max:30'],
            'student_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAcademicTranscriptData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_transkrip', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Mahasiswa Transfer (rep-daftarmhstransfer).
     */
    public function transferStudents(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'registration_type' => ['nullable', 'string', 'max:60'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildTransferStudentsReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'daftar-mahasiswa-pindahan')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_daftarmhstransfer', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Daftar Cekal (rep-cekalmhs).
     */
    public function studentBlocks(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentBlocksReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_cekalmhs', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Transkrip Sementara (rep-transkripsmt, single & multi-student).
     */
    public function temporaryTranscript(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'student_status' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'string', 'max:30'],
            'student_id' => ['nullable', 'integer'],
            'failed_courses_mode' => ['nullable', 'in:hide,show'],
            'use_signature' => ['nullable'],
            'show_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildTemporaryTranscriptData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_transkripsmt', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Ijazah Mahasiswa (rep-ijazah, streams A4 landscape PDF by default).
     */
    public function diploma(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'yudisium_period_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'format' => ['nullable', 'in:html,pdf'],
        ]);

        $report = $this->reportService->buildDiplomaPdfData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_ijazah', $report, defaultFormat: 'pdf');
    }

    /**
     * Render Laporan > Mahasiswa > Status KRS Mahasiswa (rep-krsmhs).
     */
    public function krsStatus(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'lecture_system_id' => ['nullable', 'integer'],
            'study_system' => ['nullable', 'integer'],
            'krs_status' => ['nullable', 'in:not_taken,taken'],
            'krs_validation' => ['nullable', 'in:unvalidated,validated'],
            'below_sks_limit' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildKrsStatusReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_krsmhs', $report);
    }

    /**
     * Render Laporan > Mahasiswa > KTM Per Mahasiswa (rep-ktm, streams A4 portrait CR80 PDF by default).
     */
    public function studentCard(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'entry_period_id' => ['nullable', 'integer'],
            'valid_until' => ['nullable', 'date'],
            'format' => ['nullable', 'in:html,pdf'],
        ]);

        $report = $this->reportService->buildStudentCardPdfData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_ktm', $report, defaultFormat: 'pdf');
    }

    /**
     * Render Laporan > Mahasiswa > Rekap Absensi Mahasiswa (rep-rekapabsenmhs).
     */
    public function attendanceRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAttendanceRecapReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapabsenmhs', $report);
    }

    /**
     * Render Laporan > Mahasiswa > KHS Mahasiswa Kolektif (rep-khsmhskolektif).
     */
    public function collectiveKhs(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'student_id' => ['nullable', 'integer'],
            'use_signature' => ['nullable'],
            'show_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildCollectiveKhsReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_khsmhskolektif', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Monitoring Absensi Mahasiswa (rep-absensimhs).
     */
    public function attendanceMonitoring(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'up_to_meeting' => ['nullable', 'integer', 'min:1', 'max:16'],
            'absent_count' => ['nullable', 'integer', 'min:1', 'max:16'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAttendanceMonitoringReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_absensimhs', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Masa Studi (rep-masastudi).
     */
    public function studyDuration(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'student_status' => ['nullable', 'string', 'max:30'],
            'semester_status' => ['nullable', 'string', 'max:30'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudyDurationReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_masastudi', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Nilai Konversi (rep-nilaikonversi).
     */
    public function gradeConversion(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'student_id' => ['nullable', 'integer'],
            'use_signature' => ['nullable'],
            'show_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildGradeConversionReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_nilaikonversi', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Kurikulum Mahasiswa (rep-kurikulummhs).
     */
    public function studentCurriculum(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'student_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentCurriculumReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_kurikulummhs', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Surat Keterangan Mahasiswa (rep-surataktif).
     */
    public function studentCertificate(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'certificate_type' => ['nullable', 'string', 'max:40'],
            'unit' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'use_signature' => ['nullable'],
            'show_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentCertificateData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_surataktif', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Jadwal Kuliah Semester Ini (rep-jadwalkuliah).
     */
    public function semesterSchedule(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'study_system' => ['nullable', 'integer'],
            'lecture_system_id' => ['nullable', 'integer'],
            'lecture_class_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildSemesterScheduleReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_jadwalkuliah', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Presentase Kehadiran Mahasiswa (rep-prosentaseabs).
     */
    public function attendancePercentage(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'spread_study_program_id' => ['nullable', 'integer'],
            'min_absent' => ['nullable', 'integer', 'min:0', 'max:32'],
            'max_absent' => ['nullable', 'integer', 'min:0', 'max:32'],
            'show_contact' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
            'repeat_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAttendancePercentageReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_prosentaseabs', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Isi Absensi Mahasiswa (rep-isiabsensi).
     */
    public function attendanceFill(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'spread_study_program_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAttendanceFillReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_isiabsensi', $report);
    }

    /**
     * Render upgraded Laporan > Perkuliahan > Pelaksanaan Perkuliahan (rep-perkuliahan).
     */
    public function lectureExecution(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'class_name' => ['nullable', 'string', 'max:80'],
            'distributed_unit' => ['nullable', 'string', 'max:100'],
            'spread_study_program_id' => ['nullable', 'integer'],
            'lecture_class_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'lecturer_id' => ['nullable', 'integer'],
            'show_time' => ['nullable'],
            'blank_topic' => ['nullable'],
            'orientation' => ['nullable', 'in:landscape,portrait'],
            'use_signature' => ['nullable'],
            'show_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLectureExecutionReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'jurnal-pelaksanaan-perkuliahan')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_perkuliahan', $report);
    }

    /**
     * Render Laporan > Perkuliahan > MK Mengulang (rep-mkmengulang).
     */
    public function repeatingCourses(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildRepeatingCoursesReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_mkmengulang', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Laporan Kuesioner (rep-angket).
     */
    public function questionnaire(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildQuestionnaireReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_angket', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Berita Acara Ujian (rep-absensiujian).
     */
    public function examMinutes(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'exam_type' => ['nullable', 'in:UTS,UAS,uts,uas'],
            'exam_date' => ['nullable', 'date'],
            'participant_scope' => ['nullable', 'in:all,group'],
            'show_minutes_page' => ['nullable'],
            'show_signature' => ['nullable'],
            'per_page' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildExamMinutesReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_absensiujian', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Kartu Ujian (rep-kartuujian).
     */
    public function examCard(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'exam_type' => ['nullable', 'in:UTS,UAS,uts,uas'],
            'student_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildExamCardReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_kartuujian', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Kurikulum Prodi (rep-kurikulumprodi).
     */
    public function curriculumProgram(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'curriculum_year' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudyProgramCurriculumReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_kurikulumprodi', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Silabus Mata Kuliah (rep-silabus).
     */
    public function courseSyllabus(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'curriculum_year' => ['nullable', 'string', 'max:20'],
            'study_program_id' => ['nullable', 'integer'],
            'course_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildCourseSyllabusReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_silabus', $report);
    }

    /**
     * Render Detail of MK Mengulang: Mahasiswa Mengulang Mata Kuliah (rep-mhsmkmengulang).
     */
    public function repeatingCourseStudents(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer'],
            'course_code' => ['nullable', 'string', 'max:40'],
            'curriculum_year' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildRepeatingCourseStudentsReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_mhsmkmengulang', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Distribusi KRS Mahasiswa (rep-distribusikrsmhs).
     */
    public function krsDistribution(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildKrsDistributionReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_distribusikrsmhs', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Daftar Matakuliah (rep-matakuliah, 15 columns + optional xlsx).
     */
    public function courseList(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'curriculum_year' => ['nullable', 'string', 'max:20'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'course_type' => ['nullable', 'integer'],
            'course_type_id' => ['nullable', 'integer'],
            'course_group' => ['nullable', 'integer'],
            'course_group_id' => ['nullable', 'integer'],
            'coordinator_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildCourseListReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'daftar-matakuliah')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_matakuliah', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Mahasiswa Tercekal Ujian (rep-cekalujian).
     */
    public function examBlockedStudents(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'curriculum_year' => ['nullable', 'string', 'max:20'],
            'lecture_class_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildExamBlockedStudentsReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_cekalujian', $report);
    }

    /**
     * Render Laporan > Perkuliahan > Rekap Edom Mahasiswa (rep-rekapedommhs).
     */
    public function edomRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'questionnaire_status' => ['nullable', 'in:all,filled,unfilled,valid,invalid'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildEdomRecapReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapedommhs', $report);
    }

    /**
     * Render Laporan > Dosen > Jadwal Mengajar Semester Dosen (rep-jadwalajar).
     */
    public function lecturerSemesterSchedule(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerSemesterScheduleData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_jadwalajar', $report);
    }

    /**
     * Render Laporan > Dosen > Daftar Dosen (rep-daftardosen).
     */
    public function lecturerList(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'employee_type' => ['nullable', 'integer'],
            'employee_type_id' => ['nullable', 'integer'],
            'rank_grade' => ['nullable', 'integer'],
            'rank_id' => ['nullable', 'integer'],
            'last_education' => ['nullable', 'integer'],
            'last_education_id' => ['nullable', 'integer'],
            'functional_position' => ['nullable', 'integer'],
            'functional_position_id' => ['nullable', 'integer'],
            'structural_position' => ['nullable', 'integer'],
            'structural_position_id' => ['nullable', 'integer'],
            'active_status' => ['nullable', 'string', 'max:40'],
            'employee_status_id' => ['nullable', 'string', 'max:40'],
            'show_homebase' => ['nullable'],
            'show_employee_type' => ['nullable'],
            'show_rank_grade' => ['nullable'],
            'show_last_education' => ['nullable'],
            'show_functional_position' => ['nullable'],
            'show_structural_position' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerListReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_daftardosen', $report);
    }

    /**
     * Render Laporan > Dosen > Rasio Dosen (rep-rasiodosenins).
     */
    public function lecturerRatio(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerRatioReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rasiodosenins', $report);
    }

    /**
     * Render Laporan > Dosen > Rekap Presensi Dosen (rep-rekapabsendosen).
     */
    public function lecturerAttendanceRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'string', 'max:30'],
            'end_date' => ['nullable', 'string', 'max:30'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
            'repeat_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerAttendanceRecapData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapabsendosen', $report);
    }

    /**
     * Render Laporan > Dosen > SK Jadwal Mengajar Dosen (rep-jadwalmengajar).
     */
    public function lecturerTeachingSk(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecturer_id' => ['nullable', 'integer'],
            'show_participants' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerTeachingSkData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_jadwalmengajar', $report);
    }

    /**
     * Render Laporan > Dosen > Rekap Jadwal Mengajar Dosen (rep-rekapmengajar).
     */
    public function lecturerScheduleRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'curriculum_year' => ['nullable', 'string', 'max:20'],
            'study_system' => ['nullable', 'integer'],
            'lecture_system_id' => ['nullable', 'integer'],
            'lecture_class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'show_total_sks' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerTeachingScheduleRecapData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapmengajar', $report);
    }

    /**
     * Render Laporan > Dosen > Distribusi Dosen Wali (rep-distribusidosenwali, HTML/PDF/XLSX).
     */
    public function advisorDistribution(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAdvisorDistributionReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'distribusi-dosen-wali')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_distribusidosenwali', $report);
    }

    /**
     * Render Laporan > Dosen > Jurnal Perwalian (rep-jurnalperwalian).
     */
    public function advisingJournal(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecturer_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'student_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAdvisingJournalReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_jurnalperwalian', $report);
    }

    /**
     * Render Laporan > Dosen > Dosen Pembimbing (rep-dpa, HTML/PDF/XLSX).
     */
    public function supervisorStudents(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'guidance_type' => ['nullable', 'string', 'max:40'],
            'lecturer_id' => ['nullable', 'integer'],
            'employee_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildSupervisorReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'dosen-pembimbing')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_dpa', $report);
    }

    /**
     * Render Laporan > Dosen > Honorarium Dosen (rep-honordosen).
     */
    public function lecturerHonorarium(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'start_date' => ['nullable', 'string', 'max:30'],
            'end_date' => ['nullable', 'string', 'max:30'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'employee_types' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerHonorariumReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_honordosen', $report);
    }

    /**
     * Render Laporan > Dosen > Kelengkapan Biodata Dosen (rep-kelengkapanbiodosen).
     */
    public function lecturerBiodataCompleteness(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'active_status' => ['nullable', 'string', 'max:40'],
            'employee_status_id' => ['nullable', 'string', 'max:40'],
            'employee_type' => ['nullable', 'integer'],
            'employee_type_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerBiodataCompletenessData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_kelengkapanbiodosen', $report);
    }

    /**
     * Render Laporan > Dosen > Detail Presensi Dosen (rep-isiabsensidosen).
     */
    public function lecturerAttendanceFill(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecture_class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerAttendanceFillData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_isiabsensidosen', $report);
    }

    /**
     * Render Laporan > Dosen > Laporan EDOM Per Dosen (rep-rekapedomdosen).
     */
    public function lecturerEdom(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'homebase_unit_key' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'template' => ['nullable', 'in:recap,detail'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerEdomReportData(array_merge($request->query(), $validated));

        $view = ($report['template'] ?? 'recap') === 'detail'
            ? 'academic.reports.rep_rekapedomdosen_detail'
            : 'academic.reports.rep_rekapedomdosen_recap';

        return $this->respond($request, $view, $report);
    }

    /**
     * Render Laporan > Dosen > Rekap Beban SKS Ajar (rep-bebansksajar).
     */
    public function lecturerTeachingSksRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLecturerTeachingSksRecapData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_bebansksajar', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Proposal Tugas Akhir (rep-proposalskripsi).
     */
    public function thesisProposals(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'string', 'max:40'],
            'supervisor_status' => ['nullable', 'string', 'max:40'],
            'thesis_type' => ['nullable', 'string', 'max:40'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisProposalReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'daftar-proposal-tugas-akhir')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_proposalskripsi', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Jadwal Ujian Tugas Akhir (rep-jadwalujita).
     */
    public function thesisExamSchedule(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'stage' => ['nullable', 'string', 'max:120'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisExamScheduleReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'jadwal-ujian-tugas-akhir')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_jadwalujita', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Jumlah Mahasiswa Tugas Akhir (rep-totalmhsskripsi).
     */
    public function thesisStudentCount(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'start_academic_period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisStudentCountReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'jumlah-mahasiswa-tugas-akhir')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_totalmhsskripsi', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Bimbingan TA (rep-bimbinganta).
     */
    public function thesisGuidance(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'report_type' => ['nullable', 'in:proposal,thesis'],
            'type' => ['nullable', 'in:proposal,thesis'],
            'stage' => ['nullable', 'string', 'max:40'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'string', 'max:40'],
            'student_id' => ['nullable', 'integer'],
            'student_query' => ['nullable', 'string', 'max:150'],
            'advisor_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisGuidanceReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'bimbingan-tugas-akhir')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_bimbinganta', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Rekap Mahasiswa Tugas Akhir (rep-mhsskripsi).
     */
    public function thesisStudentRecap(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'thesis_type' => ['nullable', 'string', 'max:40'],
            'thesis_stage' => ['nullable', 'string', 'max:120'],
            'stage' => ['nullable', 'string', 'max:120'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisStudentRecapReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'rekap-mahasiswa-tugas-akhir')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_mhsskripsi', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Nilai Ujian Tugas Akhir (rep-nilaiujiskripsi).
     */
    public function thesisExamScores(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'start_academic_period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'entry_period' => ['nullable', 'string', 'max:30'],
            'stage' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:40'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisExamScoresReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'nilai-ujian-tugas-akhir')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_nilaiujiskripsi', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Daftar Wisuda / Yudisium (rep-daftarwisuda).
     */
    public function graduationYudisiumList(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'yudisium_period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'is_graduation_only' => ['nullable'],
            'graduation_only' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildGraduationYudisiumListData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_daftarwisuda', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Daftar Yudisium (rep-yudisium).
     */
    public function yudisiumParticipants(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'yudisium_period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'diploma_collection_status' => ['nullable', 'string', 'max:30'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildYudisiumParticipantsReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'daftar-yudisium')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_yudisium', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Rekap Bimbingan TA (rep-rekappembimbingta).
     */
    public function thesisAdvisorRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisAdvisorRecapReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekappembimbingta', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Berita Acara TA (rep-beritaacarata).
     */
    public function thesisDefenseMinutes(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'thesis_type' => ['nullable', 'string', 'max:40'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'string', 'max:40'],
            'stage' => ['nullable', 'string', 'max:120'],
            'exam_date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'student_id' => ['nullable', 'integer'],
            'final_thesis_id' => ['nullable', 'integer'],
            'student_query' => ['nullable', 'string', 'max:150'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisDefenseMinutesData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'berita-acara-tugas-akhir')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_beritaacarata', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Berita Acara Proposal TA (rep-beritaacaraajuta).
     */
    public function proposalDefenseMinutes(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'thesis_type' => ['nullable', 'string', 'max:40'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'string', 'max:40'],
            'exam_date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'student_id' => ['nullable', 'integer'],
            'student_query' => ['nullable', 'string', 'max:150'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildProposalDefenseMinutesData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'berita-acara-proposal-ta')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_beritaacaraajuta', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Buku Wisuda (rep-bukuwisuda).
     */
    public function graduationBook(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'graduation_period_id' => ['nullable', 'integer'],
            'report_type' => ['nullable', 'in:book,photo'],
            'per_page' => ['nullable', 'integer', 'in:4,6,8,9,12'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildGraduationBookReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_bukuwisuda', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Distribusi Dosen Tugas Akhir (rep-distgsakhir).
     */
    public function thesisLecturerDistribution(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecturer_id' => ['nullable', 'integer'],
            'thesis_status' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'max:40'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisLecturerDistributionData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_distgsakhir', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Nilai Uji Proposal Tugas Akhir (rep-nilaiproposalta).
     */
    public function proposalExamScores(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildProposalExamScoresReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_nilaiproposalta', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > SK Penetapan Pembimbing (rep-skpembimbingta).
     */
    public function thesisAdvisorSk(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'sk_type' => ['nullable', 'in:proposal,thesis'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisAdvisorSkData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_skpembimbingta', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > SK Penguji Tugas Akhir (rep-skpengujita).
     */
    public function thesisExaminerSk(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'sk_type' => ['nullable', 'in:proposal,thesis'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisExaminerSkData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_skpengujita', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Monitoring Syarat dan Validasi Syarat TA (rep-monitoringsyaratta).
     */
    public function thesisRequirementMonitoring(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'start_period_ids' => ['nullable', 'array', 'max:2'],
            'start_period_ids.*' => ['integer'],
            'study_program_ids' => ['nullable', 'array'],
            'study_program_ids.*' => ['integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'requirement_status' => ['nullable', 'in:all,complete,incomplete'],
            'thesis_type' => ['nullable', 'string', 'max:40'],
            'thesis_status' => ['nullable', 'string', 'max:40'],
            'stage_id' => ['nullable', 'string', 'max:120'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisRequirementMonitoringData(
            array_merge($request->query(), $validated),
            'thesis',
        );

        return $this->respond($request, 'academic.reports.rep_monitoring_syarat', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Monitoring Syarat Validasi Proposal Tugas Akhir (rep-monitoringproposalta).
     */
    public function proposalRequirementMonitoring(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'study_program_ids' => ['nullable', 'array'],
            'study_program_ids.*' => ['integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'requirement_status' => ['nullable', 'in:all,complete,incomplete'],
            'thesis_type' => ['nullable', 'string', 'max:40'],
            'thesis_status' => ['nullable', 'string', 'max:40'],
            'stage_id' => ['nullable', 'string', 'max:120'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildThesisRequirementMonitoringData(
            array_merge($request->query(), $validated),
            'proposal',
        );

        return $this->respond($request, 'academic.reports.rep_monitoring_syarat', $report);
    }

    /**
     * Render Laporan > Nilai > IPK Mahasiswa (GET /academic/rep-ipk).
     */
    public function studentGpa(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_period_id' => ['nullable', 'integer'],
            'admission_path' => ['nullable', 'string', 'max:80'],
            'admission_wave' => ['nullable', 'string', 'max:80'],
            'study_system' => ['nullable', 'string', 'max:80'],
            'min_gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'max_gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'target' => ['nullable', 'string', 'max:40'],
            'student_status' => ['nullable', 'string', 'max:40'],
            'semester_status' => ['nullable', 'string', 'max:40'],
            'gpa_type' => ['nullable', 'in:ipk_lulus,ipk,ips'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentGpaReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_ipk', $report);
    }

    /**
     * Render Laporan > Nilai > Rekap Laporan IPK (GET /academic/rep-rekapipk).
     */
    public function gpaRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'curriculum_year' => ['nullable', 'string', 'max:20'],
            'education_level_id' => ['nullable', 'string', 'max:40'],
            'entry_period_id' => ['nullable', 'integer'],
            'admission_path' => ['nullable', 'string', 'max:80'],
            'admission_wave' => ['nullable', 'string', 'max:80'],
            'study_system' => ['nullable', 'string', 'max:80'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildGpaRecapReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapipk', $report);
    }

    /**
     * Render Laporan > Nilai > Distribusi Nilai (GET /academic/rep-distribusinilai).
     */
    public function gradeDistribution(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'is_filled' => ['nullable', 'string', 'max:20'],
            'filled_status' => ['nullable', 'string', 'max:20'],
            'is_locked' => ['nullable', 'string', 'max:20'],
            'lock_status' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildGradeDistributionReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_distribusinilai', $report);
    }

    /**
     * Render Laporan > Nilai > Nilai KKN (GET /academic/rep-nilaikkn).
     */
    public function kknGrades(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'study_program_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildKknGradeReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_nilaikkn', $report);
    }

    /**
     * Render Laporan > Nilai > Cetak Nilai Perkuliahan (GET /academic/rep-nilaikuliah).
     */
    public function lectureGrades(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'lecture_class_id' => ['nullable', 'integer'],
            'class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'student_class_id' => ['nullable', 'integer'],
            'grade_status' => ['nullable', 'string', 'max:30'],
            'pass_status' => ['nullable', 'string', 'max:30'],
            'orientation' => ['nullable', 'in:portrait,landscape'],
            'use_signature' => ['nullable'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildLectureGradesReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_nilaikuliah', $report);
    }

    /**
     * Render Laporan > Nilai > Nilai Mahasiswa (GET /academic/rep-nilaimhs).
     */
    public function studentGradeList(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'study_system' => ['nullable', 'string', 'max:80'],
            'lecture_system_id' => ['nullable', 'integer'],
            'lecture_class_id' => ['nullable', 'integer'],
            'class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentGradeListReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_nilaimhs', $report);
    }

    /**
     * Render Laporan > Nilai > Ranking IPK (GET /academic/rep-ipktertinggi).
     */
    public function gpaRanking(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'admission_wave' => ['nullable', 'string', 'max:80'],
            'admission_wave_id' => ['nullable', 'integer'],
            'study_system' => ['nullable', 'string', 'max:80'],
            'lecture_system_id' => ['nullable', 'integer'],
            'class_group' => ['nullable', 'string', 'max:80'],
            'student_class_id' => ['nullable', 'integer'],
            'admission_path' => ['nullable', 'string', 'max:80'],
            'admission_track_id' => ['nullable', 'integer'],
            'concentration_id' => ['nullable', 'string', 'max:80'],
            'concentration' => ['nullable', 'string', 'max:120'],
            'limit' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildGpaRankingReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_ipktertinggi', $report);
    }

    /**
     * Render Laporan > Nilai > Nilai MK per Periode (GET /academic/rep-nilaimk).
     */
    public function coursePeriodGrades(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'course_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildCoursePeriodGradesReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_nilaimk', $report);
    }

    /**
     * Render Laporan > Nilai > Laporan Kunci Nilai Perkuliahan (GET /academic/rep-kuncinilai).
     */
    public function gradeLock(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildGradeLockReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_kuncinilai', $report);
    }

    /**
     * Render Laporan > Administrasi > Rekap Kuesioner (GET /academic/rep-rekapangket).
     */
    public function questionnaireRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'homebase_unit_key' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildQuestionnaireRecapReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapangket', $report);
    }

    /**
     * Render Laporan > Administrasi > Rekap KRS (GET /academic/rep-rekapkrs).
     */
    public function krsRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildKrsRecapReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapkrs', $report);
    }

    /**
     * Render upgraded Laporan > Administrasi > Status Semester Mahasiswa (GET /academic/rep-statussemester).
     */
    public function studentSemesterStatus(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'semester_status' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'max:40'],
            'krs_status' => ['nullable', 'string', 'max:30'],
            'has_krs' => ['nullable'],
            'krs_approved' => ['nullable'],
            'study_system' => ['nullable', 'integer'],
            'lecture_system_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'string', 'max:20'],
            'limit' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:html,pdf,xlsx'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentSemesterStatusReportData(array_merge($request->query(), $validated));

        if (strtolower((string) $request->query('format', 'html')) === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                ((string) ($report['filename_slug'] ?? 'status-semester-mahasiswa')).'.xlsx',
            );
        }

        return $this->respond($request, 'academic.reports.rep_statussemester', $report);
    }

    /**
     * Render Laporan > Administrasi > Jumlah Mahasiswa Per Status (GET /academic/rep-statusmhs5thn).
     */
    public function studentCountByStatus(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'student_status' => ['nullable', 'string', 'max:50'],
            'cohort_start' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'cohort_end' => ['nullable', 'integer', 'min:1990', 'max:2100', 'gte:cohort_start'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentCountByStatusReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_statusmhs5thn', $report);
    }

    /**
     * Render upgraded Laporan > Administrasi > Status Mahasiswa (GET /academic/rep-statusmhs).
     */
    public function studentStatusRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'student_status' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentStatusRecapReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_statusmhs', $report);
    }

    /**
     * Render Laporan > Administrasi > Kalender Akademik (GET /academic/rep-kalender).
     */
    public function academicCalendar(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildAcademicCalendarReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_kalender', $report);
    }

    /**
     * Render Laporan > Administrasi > Kapasitas Kelas (GET /academic/rep-kapasitaskelas).
     */
    public function classCapacity(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildClassCapacityAndMonitoringData(array_merge($request->query(), $validated), 'capacity');

        return $this->respond($request, 'academic.reports.rep_kapasitaskelas', $report);
    }

    /**
     * Render Laporan > Administrasi > Monitoring Kelas (GET /academic/rep-monitoringkelas).
     */
    public function classMonitoring(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'curriculum_year' => ['nullable', 'string', 'max:10'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'class_group' => ['nullable', 'string', 'max:100'],
            'student_class_id' => ['nullable', 'integer'],
            'lecturer_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildClassCapacityAndMonitoringData(array_merge($request->query(), $validated), 'monitoring');

        return $this->respond($request, 'academic.reports.rep_monitoringkelas', $report);
    }

    /**
     * Render Laporan > Administrasi > Daftar Pegawai (GET /academic/rep-daftarpeg).
     */
    public function employeeList(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'homebase_unit_key' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'employee_type' => ['nullable', 'string', 'max:50'],
            'employee_type_id' => ['nullable', 'integer'],
            'gender' => ['nullable', 'string', 'max:20'],
            'active_status' => ['nullable', 'string', 'max:50'],
            'employee_status_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildEmployeeListReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_daftarpeg', $report);
    }

    /**
     * Render Laporan > Administrasi > Jadwal Mingguan Prodi (GET /academic/rep-jadwalmingguanprodi).
     */
    public function weeklyProgramSchedule(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'lecturer_id' => ['nullable', 'integer'],
            'curriculum_year' => ['nullable', 'string', 'max:10'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildWeeklyProgramScheduleReportData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_jadwalmingguanprodi', $report);
    }

    /**
     * Render upgraded Laporan > Administrasi > Rekap Mahasiswa (GET /academic/rep-rekapmhsprodi).
     */
    public function studentRecapByProgram(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'study_program_id' => ['nullable', 'string', 'max:100'],
            'entry_year' => ['nullable', 'string', 'max:10'],
            'admission_wave' => ['nullable', 'string', 'max:100'],
            'admission_wave_id' => ['nullable', 'integer'],
            'admission_path' => ['nullable', 'string', 'max:100'],
            'admission_track_id' => ['nullable', 'integer'],
            'study_system' => ['nullable', 'string', 'max:100'],
            'lecture_system_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentRecapByProgramData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapmhsprodi', $report);
    }

    /**
     * Render Laporan > Administrasi > Rekap Kuesioner Per Pertanyaan (GET /academic/rep-rekapangketperpertanyaan).
     */
    public function questionnairePerQuestion(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'homebase_unit_key' => ['nullable', 'string', 'max:100'],
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'education_level_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildQuestionnairePerQuestionData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapangketperpertanyaan', $report);
    }

    /**
     * Render Laporan > Administrasi > Rekap Biodata Mahasiswa (GET /academic/rep-rekapbiodata).
     */
    public function studentBiodataRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'entry_period_id' => ['nullable', 'integer'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'study_system' => ['nullable', 'string', 'max:100'],
            'lecture_system_id' => ['nullable', 'integer'],
            'student_status' => ['nullable', 'string', 'max:50'],
            'semester_status' => ['nullable', 'string', 'max:50'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildStudentBiodataRecapData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_rekapbiodata', $report);
    }

    /**
     * Render Laporan > Administrasi > Rekap Kuesioner Layanan (GET /academic/rep-kuesionerlayanan).
     */
    public function serviceQuestionnaireRecap(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $validated = $request->validate([
            'unit_key' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:100'],
            'academic_period_id' => ['nullable', 'integer'],
            'period_id' => ['nullable', 'integer'],
            'answer_type' => ['nullable', 'in:scale,essay'],
            'format' => ['nullable', 'in:html,pdf'],
            'use_kop' => ['nullable'],
            'show_kop' => ['nullable'],
        ]);

        $report = $this->reportService->buildServiceQuestionnaireRecapData(array_merge($request->query(), $validated));

        return $this->respond($request, 'academic.reports.rep_kuesionerlayanan', $report);
    }

    /**
     * Stream DomPDF A4 PDF when format=pdf and DomPDF is installed, or render HTML print view.
     *
     * @param  array<string, mixed>  $report
     */
    private function respond(Request $request, string $view, array $report, string $defaultFormat = 'html'): Response
    {
        $format = strtolower((string) $request->query('format', $defaultFormat));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-akademik');
        $orientation = (string) ($report['orientation'] ?? 'portrait');

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView($view, [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', $orientation)
                ->stream("{$slug}.pdf");
        }

        return response()->view($view, [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Authorize /academic panel access and sync session/user locale.
     */
    private function authorizeAcademic(Request $request): User
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! LectureClassResource::canViewAny()
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $user;
    }
}
