<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Reports\StudentAcademicStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentProgramRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentSemesterStatusReportPage;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared report data builder and Excel exporter for the 3 SIM Akademik
 * Laporan > Administrasi reports:
 * - rep-statussemester (Status Semester Mahasiswa)
 * - rep-rekapmhsprodi (Rekap Mahasiswa)
 * - rep-statusmhs (Status Mahasiswa)
 */
class AcademicAdminReportService
{
    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Student row limit options for Laporan Status Semester Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function studentLimitOptions(): array
    {
        return [
            '10' => '10',
            '25' => '25',
            '50' => '50',
            '100' => '100',
            'all' => __('academic.reports.admin_reports.limit_all'),
        ];
    }

    /**
     * Admission wave (Gelombang) options from existing admission_waves or ref_admission_waves.
     *
     * @return array<int, string>
     */
    public function getAdmissionWaveOptions(): array
    {
        if (Schema::hasTable('admission_waves')) {
            $waves = AdmissionWave::query()
                ->orderBy('wave_number')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();

            if ($waves !== []) {
                return $waves;
            }
        }

        if (Schema::hasTable('ref_admission_waves')) {
            return RefAdmissionWave::query()
                ->orderBy('code')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();
        }

        return [];
    }

    /**
     * Admission track / path (Jalur) options from existing admission_tracks or ref_admission_tracks.
     *
     * @return array<int, string>
     */
    public function getAdmissionTrackOptions(): array
    {
        if (Schema::hasTable('admission_tracks')) {
            $tracks = AdmissionTrack::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();

            if ($tracks !== []) {
                return $tracks;
            }
        }

        if (Schema::hasTable('ref_admission_tracks')) {
            return RefAdmissionTrack::query()
                ->orderBy('code')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();
        }

        return [];
    }

    /**
     * Lecture system (Sistem Kuliah) options from ref_learning_systems.
     *
     * @return array<int, string>
     */
    public function getLectureSystemOptions(): array
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return [];
        }

        return RefLearningSystem::query()
            ->orderBy('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Stream an .xlsx export delegating to the shared PhpSpreadsheet formatter.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function streamExcelExport(string $title, array $headers, array $rows, string $filename): StreamedResponse
    {
        return $this->classReportService->streamExcelExport($title, $headers, $rows, $filename);
    }

    /**
     * Build payload for Laporan > Administrasi > Status Semester Mahasiswa (rep-statussemester).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentSemesterStatusReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->semesterStatusService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $statusFilter = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $hasKrs = filter_var($filters['has_krs'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $krsApproved = filter_var($filters['krs_approved'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $showContact = filter_var($filters['show_contact'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $limitRaw = (string) ($filters['limit'] ?? 'all');
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);
        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;

        $query = StudentSemesterStatus::query()
            ->with(['student.studyProgram', 'academicPeriod'])
            ->when($periodId !== null, static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $periodId))
            ->whereHas('student', static function (Builder $q) use ($targetProgramIds, $entryYear): void {
                $q->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $inner): Builder => $inner->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $inner): Builder => $inner->whereRaw('1 = 0'))
                    ->when(filled($entryYear), static function (Builder $inner) use ($entryYear): void {
                        $yearInt = (int) $entryYear;
                        $inner->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                            $yr->where('cohort_year', $yearInt)
                                ->orWhere('entry_period_code', 'like', $entryYear.'%');
                        });
                    });
            });

        if ($statusFilter !== null) {
            $query->where('status', $statusFilter);
        }

        if ($hasKrs) {
            $query->whereIn('krs_status', [
                StudentSemesterStatus::KRS_PENDING,
                StudentSemesterStatus::KRS_APPROVED,
            ]);
        }

        if ($krsApproved) {
            $query->where('krs_status', StudentSemesterStatus::KRS_APPROVED);
        }

        $records = $query
            ->get()
            ->sortBy(static fn (StudentSemesterStatus $row): string => (string) ($row->student?->nim ?? ''))
            ->values();

        if (is_numeric($limitRaw) && (int) $limitRaw > 0) {
            $records = $records->take((int) $limitRaw)->values();
        }

        $statusLabels = SemesterStatusService::semesterStatusOptions();
        $krsLabels = SemesterStatusService::krsStatusOptions();

        $rows = [];
        $excelRows = [];

        foreach ($records as $idx => $record) {
            $student = $record->student;
            if (! $student instanceof Student) {
                continue;
            }

            $contactParts = array_filter([
                $student->email ?: $student->campus_email ?: $student->personal_email,
                $student->phone ?: $student->mobile_phone,
            ]);
            $contactDisplay = $contactParts !== [] ? implode(' / ', $contactParts) : '-';

            $entryYearDisplay = (string) ($student->cohort_year ?: substr((string) $student->entry_period_code, 0, 4) ?: '-');
            $statusDisplay = $statusLabels[(string) $record->status] ?? (string) $record->status;
            $krsDisplay = $krsLabels[(string) $record->krs_status] ?? (string) $record->krs_status;
            $ipsDisplay = number_format((float) $record->ips, 2, ',', '.');
            $ipkDisplay = number_format((float) $record->ipk, 2, ',', '.');

            $rows[] = [
                'no' => $idx + 1,
                'nim' => (string) $student->nim,
                'name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'entry_year' => $entryYearDisplay,
                'contact' => $contactDisplay,
                'status' => $statusDisplay,
                'krs_status' => $krsDisplay,
                'semester_credits' => (int) $record->semester_credits,
                'ips' => $ipsDisplay,
                'ipk' => $ipkDisplay,
                'max_credit_limit' => (int) $record->max_credit_limit,
            ];

            $excelRow = [
                (string) ($idx + 1),
                (string) $student->nim,
                (string) $student->full_name,
                $entryYearDisplay,
            ];
            if ($showContact) {
                $excelRow[] = $contactDisplay;
            }
            $excelRow = array_merge($excelRow, [
                $statusDisplay,
                $krsDisplay,
                (string) $record->semester_credits,
                $ipsDisplay,
                $ipkDisplay,
                (string) $record->max_credit_limit,
            ]);
            $excelRows[] = $excelRow;
        }

        $excelHeaders = [
            __('academic.reports.admin_reports.columns.no'),
            __('academic.reports.admin_reports.columns.nim'),
            __('academic.reports.admin_reports.columns.name'),
            __('academic.reports.admin_reports.columns.entry_year'),
        ];
        if ($showContact) {
            $excelHeaders[] = __('academic.reports.admin_reports.columns.contact');
        }
        $excelHeaders = array_merge($excelHeaders, [
            __('academic.reports.admin_reports.columns.status'),
            __('academic.reports.admin_reports.columns.krs'),
            __('academic.reports.admin_reports.columns.semester_credits'),
            __('academic.reports.admin_reports.columns.ips'),
            __('academic.reports.admin_reports.columns.ipk'),
            __('academic.reports.admin_reports.columns.max_credit_limit'),
        ]);

        return [
            'title' => __('academic.reports.student_semester_status.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'show_contact' => $showContact,
            'back_url' => StudentSemesterStatusReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'period' => (string) ($period?->name ?? '-'),
                'unit' => $this->semesterStatusService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports.common.placeholders.all'),
                'status' => $statusFilter !== null
                    ? ($statusLabels[$statusFilter] ?? $statusFilter)
                    : __('academic.reports.common.placeholders.all'),
            ],
            'rows' => $rows,
            'excel_headers' => $excelHeaders,
            'excel_rows' => $excelRows,
            'filename_slug' => 'status-semester-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Administrasi > Rekap Mahasiswa (rep-rekapmhsprodi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentProgramRecapReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->semesterStatusService->resolveDefaultUnitKey();
        $waveId = is_numeric($filters['admission_wave_id'] ?? null) ? (int) $filters['admission_wave_id'] : null;
        $trackId = is_numeric($filters['admission_track_id'] ?? null) ? (int) $filters['admission_track_id'] : null;
        $systemId = is_numeric($filters['lecture_system_id'] ?? null) ? (int) $filters['lecture_system_id'] : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);
        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;

        $students = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'lectureSystem'])
            ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
            ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
            ->when($waveId !== null, static fn (Builder $q): Builder => $q->where('admission_wave_id', $waveId))
            ->when($trackId !== null, static fn (Builder $q): Builder => $q->where('admission_track_id', $trackId))
            ->when($systemId !== null, static fn (Builder $q): Builder => $q->where('lecture_system_id', $systemId))
            ->orderBy('study_program_id')
            ->orderByDesc('cohort_year')
            ->get();

        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $akmByStudent = ($periodId !== null && $studentIds !== [])
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $periodId)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $grouped = [];

        foreach ($students as $student) {
            $program = $student->studyProgram;
            $programCode = (string) ($program?->code ?? '-');
            $programName = (string) ($program?->formatted_name ?? '-');
            $systemName = (string) ($student->lectureSystem?->name ?? $student->learning_system ?? '-');
            $entryYear = (string) ($student->cohort_year ?: substr((string) $student->entry_period_code, 0, 4) ?: '-');

            $groupKey = implode('|', [$programCode, $systemName, $entryYear]);

            if (! isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'program_code' => $programCode,
                    'program_name' => $programName,
                    'lecture_system' => $systemName,
                    'entry_year' => $entryYear,
                    'active' => 0,
                    'inactive' => 0,
                    'leave' => 0,
                    'graduated' => 0,
                    'other' => 0,
                    'total' => 0,
                ];
            }

            /** @var StudentSemesterStatus|null $akm */
            $akm = $akmByStudent->get($student->getKey());
            $statusSlug = $akm instanceof StudentSemesterStatus
                ? (string) $akm->status
                : StudentSemesterStatus::statusCodeToSlug($student->status_code);

            match ($statusSlug) {
                StudentSemesterStatus::STATUS_ACTIVE => $grouped[$groupKey]['active']++,
                StudentSemesterStatus::STATUS_INACTIVE => $grouped[$groupKey]['inactive']++,
                StudentSemesterStatus::STATUS_LEAVE => $grouped[$groupKey]['leave']++,
                StudentSemesterStatus::STATUS_GRADUATED => $grouped[$groupKey]['graduated']++,
                default => $grouped[$groupKey]['other']++,
            };

            $grouped[$groupKey]['total']++;
        }

        ksort($grouped);

        $rows = [];
        $excelRows = [];
        $totals = [
            'active' => 0,
            'inactive' => 0,
            'leave' => 0,
            'graduated' => 0,
            'other' => 0,
            'total' => 0,
        ];

        $no = 1;
        foreach ($grouped as $item) {
            $row = array_merge(['no' => $no++], $item);
            $rows[] = $row;

            foreach (['active', 'inactive', 'leave', 'graduated', 'other', 'total'] as $k) {
                $totals[$k] += (int) $item[$k];
            }

            $excelRows[] = [
                (string) $row['no'],
                (string) $row['program_code'],
                (string) $row['program_name'],
                (string) $row['lecture_system'],
                (string) $row['entry_year'],
                (string) $row['active'],
                (string) $row['inactive'],
                (string) $row['leave'],
                (string) $row['graduated'],
                (string) $row['other'],
                (string) $row['total'],
            ];
        }

        if ($rows !== []) {
            $excelRows[] = [
                '',
                '',
                __('academic.reports.admin_reports.total_label'),
                '',
                '',
                (string) $totals['active'],
                (string) $totals['inactive'],
                (string) $totals['leave'],
                (string) $totals['graduated'],
                (string) $totals['other'],
                (string) $totals['total'],
            ];
        }

        $waveOptions = $this->getAdmissionWaveOptions();
        $trackOptions = $this->getAdmissionTrackOptions();
        $systemOptions = $this->getLectureSystemOptions();

        return [
            'title' => __('academic.reports.student_program_recap.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => StudentProgramRecapReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'period' => (string) ($period?->name ?? '-'),
                'unit' => $this->semesterStatusService->resolveUnitLabel($unitKey),
                'wave' => $waveId !== null ? ($waveOptions[$waveId] ?? '-') : __('academic.reports.common.placeholders.all'),
                'track' => $trackId !== null ? ($trackOptions[$trackId] ?? '-') : __('academic.reports.common.placeholders.all'),
                'lecture_system' => $systemId !== null ? ($systemOptions[$systemId] ?? '-') : __('academic.reports.common.placeholders.all'),
            ],
            'rows' => $rows,
            'totals' => $totals,
            'excel_headers' => [
                __('academic.reports.admin_reports.columns.no'),
                __('academic.reports.admin_reports.columns.program_code'),
                __('academic.reports.admin_reports.columns.study_program'),
                __('academic.reports.admin_reports.columns.lecture_system'),
                __('academic.reports.admin_reports.columns.entry_year'),
                __('academic.administrasi.semester_status.statuses.active'),
                __('academic.administrasi.semester_status.statuses.inactive'),
                __('academic.administrasi.semester_status.statuses.leave'),
                __('academic.administrasi.semester_status.statuses.graduated'),
                __('academic.reports.admin_reports.columns.other'),
                __('academic.reports.admin_reports.columns.total'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'rekap-mahasiswa-prodi',
        ];
    }

    /**
     * Build payload for Laporan > Administrasi > Status Mahasiswa (rep-statusmhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentAcademicStatusReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->semesterStatusService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $statusFilter = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;
        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->whereIn('id', $targetProgramIds)
            ->orderBy('code')
            ->get();

        $students = $period instanceof AcademicPeriod
            ? $this->semesterStatusService->queryEligibleStudents($period, $entryYear, $targetProgramIds)
            : collect();

        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $akmByStudent = ($period instanceof AcademicPeriod && $studentIds !== [])
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $buckets = [];
        foreach ($programs as $program) {
            $buckets[(int) $program->getKey()] = [
                'study_program' => $program->formatted_name,
                'belum_ada' => 0,
                'aktif' => 0,
                'non_aktif' => 0,
                'cuti' => 0,
                'double_degree' => 0,
                'kampus_berdampak' => 0,
                'drop_out' => 0,
                'keluar' => 0,
                'lulus' => 0,
                'total' => 0,
            ];
        }

        foreach ($students as $student) {
            $pid = (int) $student->study_program_id;
            if (! isset($buckets[$pid])) {
                continue;
            }

            /** @var StudentSemesterStatus|null $akm */
            $akm = $akmByStudent->get($student->getKey());

            if ($statusFilter !== null) {
                if (! $akm instanceof StudentSemesterStatus || (string) $akm->status !== $statusFilter) {
                    continue;
                }
            }

            if (! $akm instanceof StudentSemesterStatus) {
                $buckets[$pid]['belum_ada']++;
            } else {
                match ((string) $akm->status) {
                    StudentSemesterStatus::STATUS_ACTIVE => $buckets[$pid]['aktif']++,
                    StudentSemesterStatus::STATUS_INACTIVE => $buckets[$pid]['non_aktif']++,
                    StudentSemesterStatus::STATUS_LEAVE => $buckets[$pid]['cuti']++,
                    StudentSemesterStatus::STATUS_DOUBLE_DEGREE => $buckets[$pid]['double_degree']++,
                    StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS => $buckets[$pid]['kampus_berdampak']++,
                    StudentSemesterStatus::STATUS_DROPOUT => $buckets[$pid]['drop_out']++,
                    StudentSemesterStatus::STATUS_WITHDRAWN => $buckets[$pid]['keluar']++,
                    StudentSemesterStatus::STATUS_GRADUATED => $buckets[$pid]['lulus']++,
                    default => $buckets[$pid]['non_aktif']++,
                };
            }

            $buckets[$pid]['total']++;
        }

        $numericKeys = [
            'belum_ada',
            'aktif',
            'non_aktif',
            'cuti',
            'double_degree',
            'kampus_berdampak',
            'drop_out',
            'keluar',
            'lulus',
            'total',
        ];

        $rows = [];
        $excelRows = [];
        $totals = array_fill_keys($numericKeys, 0);

        $no = 1;
        foreach ($buckets as $item) {
            $row = array_merge(['no' => $no++], $item);
            $rows[] = $row;

            foreach ($numericKeys as $k) {
                $totals[$k] += (int) $item[$k];
            }

            $excelRows[] = [
                (string) $row['no'],
                (string) $row['study_program'],
                (string) $row['belum_ada'],
                (string) $row['aktif'],
                (string) $row['non_aktif'],
                (string) $row['cuti'],
                (string) $row['double_degree'],
                (string) $row['kampus_berdampak'],
                (string) $row['drop_out'],
                (string) $row['keluar'],
                (string) $row['lulus'],
                (string) $row['total'],
            ];
        }

        if ($rows !== []) {
            $excelRows[] = [
                '',
                __('academic.reports.admin_reports.total_label'),
                (string) $totals['belum_ada'],
                (string) $totals['aktif'],
                (string) $totals['non_aktif'],
                (string) $totals['cuti'],
                (string) $totals['double_degree'],
                (string) $totals['kampus_berdampak'],
                (string) $totals['drop_out'],
                (string) $totals['keluar'],
                (string) $totals['lulus'],
                (string) $totals['total'],
            ];
        }

        $statusLabels = SemesterStatusService::semesterStatusOptions();

        return [
            'title' => __('academic.reports.student_academic_status.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => StudentAcademicStatusReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'period' => (string) ($period?->name ?? '-'),
                'unit' => $this->semesterStatusService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports.common.placeholders.all'),
                'status' => $statusFilter !== null
                    ? ($statusLabels[$statusFilter] ?? $statusFilter)
                    : __('academic.reports.common.placeholders.all'),
            ],
            'rows' => $rows,
            'totals' => $totals,
            'excel_headers' => [
                __('academic.reports.admin_reports.columns.no'),
                __('academic.reports.admin_reports.columns.study_program'),
                __('academic.administrasi.semester_status.matrix.columns.belum_ada'),
                __('academic.administrasi.semester_status.statuses.active'),
                __('academic.administrasi.semester_status.statuses.inactive'),
                __('academic.administrasi.semester_status.statuses.leave'),
                __('academic.administrasi.semester_status.statuses.double_degree'),
                __('academic.administrasi.semester_status.statuses.impactful_campus'),
                __('academic.administrasi.semester_status.statuses.dropout'),
                __('academic.administrasi.semester_status.statuses.withdrawn'),
                __('academic.administrasi.semester_status.statuses.graduated'),
                __('academic.reports.admin_reports.columns.total'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'rekap-status-akademik-mahasiswa',
        ];
    }
}
