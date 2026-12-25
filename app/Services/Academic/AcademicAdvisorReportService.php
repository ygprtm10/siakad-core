<?php

namespace App\Services\Academic;

use App\Enums\FinalProjectStatus;
use App\Filament\Academic\Pages\Reports\AdvisorDistributionReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorStudentsReportPage;
use App\Filament\Academic\Resources\AcademicAdvisors\AcademicAdvisorResource;
use App\Models\Academic\Employee;
use App\Models\Academic\FinalProject;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Report data builder and Excel exporter for:
 * - /academic/rep-mhspa (Daftar Mahasiswa Bimbingan — direct print from Pembimbing Akademik)
 * - /academic/rep-dpa (Laporan > Dosen > Dosen Pembimbing — Mahasiswa Bimbingan)
 * - /academic/rep-distribusidosenwali (Laporan > Dosen > Distribusi Dosen Wali)
 *
 * Produces logic-free view models so Blade templates contain zero @php blocks,
 * and always passes panel: 'academic' on Filament Resource/Page getUrl() calls.
 */
class AcademicAdvisorReportService
{
    public const GUIDANCE_ACADEMIC_ADVISOR = 'academic_advisor';

    public const GUIDANCE_THESIS_ADVISOR = 'thesis_advisor';

    public const GUIDANCE_PROPOSAL_ADVISOR = 'proposal_advisor';

    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
        public readonly AcademicClassReportService $classReportService,
        public readonly AcademicAdvisorService $advisorService,
    ) {}

    /**
     * Jenis Bimbingan options for Laporan > Dosen > Dosen Pembimbing.
     *
     * @return array<string, string>
     */
    public static function guidanceTypeOptions(): array
    {
        return [
            self::GUIDANCE_ACADEMIC_ADVISOR => __('academic.reports.advisor_students.guidance_types.academic_advisor'),
            self::GUIDANCE_THESIS_ADVISOR => __('academic.reports.advisor_students.guidance_types.thesis_advisor'),
            self::GUIDANCE_PROPOSAL_ADVISOR => __('academic.reports.advisor_students.guidance_types.proposal_advisor'),
        ];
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
     * Build payload for direct print Daftar Mahasiswa Bimbingan (/academic/rep-mhspa).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAdvisorListReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->semesterStatusService->resolveDefaultUnitKey();
        $advisorStatus = filled($filters['advisor_status'] ?? null) ? trim((string) $filters['advisor_status']) : null;
        $krsStatus = filled($filters['krs_status'] ?? null) ? trim((string) $filters['krs_status']) : null;
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $lectureSystemId = is_numeric($filters['lecture_system_id'] ?? null) ? (int) $filters['lecture_system_id'] : null;
        $statusFilter = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $dataStatus = filled($filters['data_status'] ?? null) ? trim((string) $filters['data_status']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);
        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;
        $periodName = $period?->name ?? '-';

        $records = $this->queryFilteredSemesterStatuses(
            periodId: $periodId,
            targetProgramIds: $targetProgramIds,
            advisorStatus: $advisorStatus,
            krsStatus: $krsStatus,
            entryYear: $entryYear,
            lectureSystemId: $lectureSystemId,
            statusFilter: $statusFilter,
            dataStatus: $dataStatus,
            employeeId: null,
        );

        $rows = [];
        $excelRows = [];
        $index = 0;

        foreach ($records as $record) {
            $index++;
            $student = $record->student;
            $advisorLabel = $this->advisorService->formatAdvisorLabel($record->advisorEmployee, $record->notes);
            $isApproved = (bool) $record->is_krs_approved || (string) $record->krs_status === StudentSemesterStatus::KRS_APPROVED;

            $row = [
                'no' => (string) $index,
                'nim' => (string) ($student?->nim ?? '-'),
                'name' => (string) ($student?->full_name ?? '-'),
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'entry_year' => (string) ($student?->getCohortYear() ?? '-'),
                'status_short' => AcademicAdvisorService::statusShortCode((string) $record->status),
                'semester_number' => (string) ((int) $record->semester_number),
                'semester_credits' => (string) ((int) $record->semester_credits),
                'max_credit_limit' => (string) ((int) $record->max_credit_limit),
                'total_credits' => (string) ((int) $record->total_credits),
                'ips' => number_format((float) $record->ips, 2),
                'ipk' => number_format((float) $record->ipk, 2),
                'is_krs_approved' => $isApproved,
                'krs_approved_text' => $isApproved
                    ? __('academic.reports.advisor_list.approved_yes')
                    : __('academic.reports.advisor_list.approved_no'),
                'advisor' => $advisorLabel !== '' ? $advisorLabel : '-',
            ];

            $rows[] = $row;
            $excelRows[] = [
                $row['no'],
                $row['nim'],
                $row['name'],
                $row['study_program'],
                $row['entry_year'],
                $row['status_short'],
                $row['semester_number'],
                $row['semester_credits'],
                $row['max_credit_limit'],
                $row['total_credits'],
                $row['ips'],
                $row['ipk'],
                $row['krs_approved_text'],
                $row['advisor'],
            ];
        }

        $krsLabels = AcademicAdvisorService::krsStatusFilterOptions();
        $paLabels = AcademicAdvisorService::advisorStatusFilterOptions();

        return [
            'title' => strtoupper(__('academic.reports.advisor_list.report_title', ['period' => $periodName])),
            'filename_slug' => 'daftar-mahasiswa-bimbingan-'.($period?->code ?? 'all'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => AcademicAdvisorResource::getUrl('index', [], panel: 'academic'),
            'meta' => [
                'unit' => $this->semesterStatusService->resolveUnitLabel($unitKey),
                'krs_status' => $krsStatus !== null
                    ? ($krsLabels[$krsStatus] ?? $krsStatus)
                    : __('academic.administrasi.academic_advisor.filters.all_krs_status'),
                'advisor_status' => $advisorStatus !== null
                    ? ($paLabels[$advisorStatus] ?? $advisorStatus)
                    : __('academic.administrasi.academic_advisor.filters.all_advisor_status'),
                'period' => $periodName,
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('academic.reports.advisor_list.columns.no'),
                __('academic.reports.advisor_list.columns.nim'),
                __('academic.reports.advisor_list.columns.name'),
                __('academic.reports.advisor_list.columns.study_program'),
                __('academic.reports.advisor_list.columns.entry_year'),
                __('academic.reports.advisor_list.columns.status_short'),
                __('academic.reports.advisor_list.columns.semester'),
                __('academic.reports.advisor_list.columns.sks'),
                __('academic.reports.advisor_list.columns.max_credits'),
                __('academic.reports.advisor_list.columns.total_sks'),
                __('academic.reports.advisor_list.columns.ips'),
                __('academic.reports.advisor_list.columns.ipk'),
                __('academic.reports.advisor_list.columns.krs_approved'),
                __('academic.reports.advisor_list.columns.advisor'),
            ],
            'excel_rows' => $excelRows,
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Dosen Pembimbing (/academic/rep-dpa).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAdvisorStudentsReportData(array $filters): array
    {
        $guidanceType = filled($filters['guidance_type'] ?? null)
            ? trim((string) $filters['guidance_type'])
            : self::GUIDANCE_ACADEMIC_ADVISOR;
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->semesterStatusService->resolveDefaultUnitKey();
        $employeeId = is_numeric($filters['employee_id'] ?? null) ? (int) $filters['employee_id'] : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);
        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;
        $selectedEmployee = $employeeId !== null ? Employee::query()->withoutUnitScope()->find($employeeId) : null;
        $guidanceOptions = self::guidanceTypeOptions();
        $guidanceLabel = $guidanceOptions[$guidanceType] ?? $guidanceOptions[self::GUIDANCE_ACADEMIC_ADVISOR];

        $groups = $guidanceType === self::GUIDANCE_ACADEMIC_ADVISOR
            ? $this->buildAcademicAdvisorGroups($periodId, $targetProgramIds, $employeeId)
            : $this->buildFinalProjectAdvisorGroups($guidanceType, $periodId, $targetProgramIds, $employeeId);

        $excelRows = [];
        foreach ($groups as $group) {
            foreach ($group['students'] as $studentRow) {
                $excelRows[] = [
                    $group['nip'],
                    $group['name'],
                    $studentRow['no'],
                    $studentRow['nim'],
                    $studentRow['name'],
                    $studentRow['study_program'],
                    $studentRow['entry_year'],
                    $studentRow['status_short'],
                    $studentRow['semester_number'],
                    $studentRow['semester_credits'],
                    $studentRow['ips'],
                    $studentRow['ipk'],
                    $studentRow['sk_number'],
                    $studentRow['sk_date'],
                ];
            }
        }

        return [
            'title' => strtoupper(__('academic.reports.advisor_students.report_title')),
            'filename_slug' => 'mahasiswa-bimbingan-'.($period?->code ?? 'all'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => AdvisorStudentsReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'guidance_type' => $guidanceLabel,
                'period' => $period?->name ?? '-',
                'unit' => $this->semesterStatusService->resolveUnitLabel($unitKey),
                'lecturer' => $selectedEmployee instanceof Employee
                    ? $this->advisorService->formatAdvisorLabel($selectedEmployee)
                    : __('academic.reports.common.placeholders.all'),
            ],
            'groups' => $groups,
            'excel_headers' => [
                __('academic.reports.advisor_students.columns.nip'),
                __('academic.reports.advisor_students.columns.lecturer_name'),
                __('academic.reports.advisor_students.columns.no'),
                __('academic.reports.advisor_students.columns.nim'),
                __('academic.reports.advisor_students.columns.student_name'),
                __('academic.reports.advisor_students.columns.study_program'),
                __('academic.reports.advisor_students.columns.entry_year'),
                __('academic.reports.advisor_students.columns.status_short'),
                __('academic.reports.advisor_students.columns.semester'),
                __('academic.reports.advisor_students.columns.sks'),
                __('academic.reports.advisor_students.columns.ips'),
                __('academic.reports.advisor_students.columns.ipk'),
                __('academic.reports.advisor_students.columns.sk_number'),
                __('academic.reports.advisor_students.columns.sk_date'),
            ],
            'excel_rows' => $excelRows,
        ];
    }

    /**
     * Build payload for Laporan > Dosen > Distribusi Dosen Wali (/academic/rep-distribusidosenwali).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAdvisorDistributionReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->semesterStatusService->resolveDefaultUnitKey();
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);
        $period = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;

        $statuses = $this->queryFilteredSemesterStatuses(
            periodId: $periodId,
            targetProgramIds: $targetProgramIds,
            advisorStatus: 'assigned',
            krsStatus: null,
            entryYear: null,
            lectureSystemId: null,
            statusFilter: null,
            dataStatus: null,
            employeeId: null,
        );

        /** @var array<int, array{employee: Employee, active: int, inactive: int, leave: int, other: int, total: int}> $buckets */
        $buckets = [];

        // Pre-include active employees whose homebase is in the selected unit scope
        $employeesInScope = Employee::query()
            ->withoutUnitScope()
            ->with('homebaseProgram')
            ->where('is_active', true)
            ->when(
                $unitKey !== $this->semesterStatusService->resolveDefaultUnitKey() && $targetProgramIds !== [],
                static fn (Builder $query): Builder => $query->whereIn('homebase_program_id', $targetProgramIds),
            )
            ->orderBy('full_name')
            ->get();

        foreach ($employeesInScope as $employee) {
            $buckets[(int) $employee->getKey()] = [
                'employee' => $employee,
                'active' => 0,
                'inactive' => 0,
                'leave' => 0,
                'other' => 0,
                'total' => 0,
            ];
        }

        foreach ($statuses as $record) {
            $employee = $record->advisorEmployee;
            if (! $employee instanceof Employee) {
                continue;
            }

            $empId = (int) $employee->getKey();
            if (! isset($buckets[$empId])) {
                $buckets[$empId] = [
                    'employee' => $employee,
                    'active' => 0,
                    'inactive' => 0,
                    'leave' => 0,
                    'other' => 0,
                    'total' => 0,
                ];
            }

            $slug = (string) $record->status;
            if ($slug === StudentSemesterStatus::STATUS_ACTIVE) {
                $buckets[$empId]['active']++;
            } elseif ($slug === StudentSemesterStatus::STATUS_INACTIVE) {
                $buckets[$empId]['inactive']++;
            } elseif ($slug === StudentSemesterStatus::STATUS_LEAVE) {
                $buckets[$empId]['leave']++;
            } else {
                $buckets[$empId]['other']++;
            }

            $buckets[$empId]['total']++;
        }

        uasort($buckets, static function (array $left, array $right): int {
            $totalCmp = $right['total'] <=> $left['total'];
            if ($totalCmp !== 0) {
                return $totalCmp;
            }

            return strcmp((string) $left['employee']->full_name, (string) $right['employee']->full_name);
        });

        $rows = [];
        $excelRows = [];
        $totals = ['active' => 0, 'inactive' => 0, 'leave' => 0, 'other' => 0, 'total' => 0];
        $index = 0;

        foreach ($buckets as $bucket) {
            $index++;
            /** @var Employee $emp */
            $emp = $bucket['employee'];

            $totals['active'] += $bucket['active'];
            $totals['inactive'] += $bucket['inactive'];
            $totals['leave'] += $bucket['leave'];
            $totals['other'] += $bucket['other'];
            $totals['total'] += $bucket['total'];

            $row = [
                'no' => (string) $index,
                'nip' => (string) ($emp->nip ?: $emp->nidn ?: '-'),
                'name' => (string) $emp->full_name_with_titles,
                'homebase' => (string) $emp->homebase_label,
                'active' => (string) $bucket['active'],
                'inactive' => (string) $bucket['inactive'],
                'leave' => (string) $bucket['leave'],
                'other' => (string) $bucket['other'],
                'total' => (string) $bucket['total'],
            ];

            $rows[] = $row;
            $excelRows[] = array_values($row);
        }

        $excelRows[] = [
            '',
            '',
            __('academic.reports.admin_reports.total_label'),
            '',
            (string) $totals['active'],
            (string) $totals['inactive'],
            (string) $totals['leave'],
            (string) $totals['other'],
            (string) $totals['total'],
        ];

        return [
            'title' => strtoupper(__('academic.reports.advisor_distribution.report_title')),
            'filename_slug' => 'distribusi-dosen-wali-'.($period?->code ?? 'all'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => AdvisorDistributionReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'period' => $period?->name ?? '-',
                'unit' => $this->semesterStatusService->resolveUnitLabel($unitKey),
            ],
            'rows' => $rows,
            'totals' => [
                'active' => (string) $totals['active'],
                'inactive' => (string) $totals['inactive'],
                'leave' => (string) $totals['leave'],
                'other' => (string) $totals['other'],
                'total' => (string) $totals['total'],
            ],
            'excel_headers' => [
                __('academic.reports.advisor_distribution.columns.no'),
                __('academic.reports.advisor_distribution.columns.nip'),
                __('academic.reports.advisor_distribution.columns.lecturer_name'),
                __('academic.reports.advisor_distribution.columns.homebase'),
                __('academic.reports.advisor_distribution.columns.active'),
                __('academic.reports.advisor_distribution.columns.inactive'),
                __('academic.reports.advisor_distribution.columns.leave'),
                __('academic.reports.advisor_distribution.columns.other'),
                __('academic.reports.advisor_distribution.columns.total'),
            ],
            'excel_rows' => $excelRows,
        ];
    }

    /**
     * Query filtered StudentSemesterStatus rows shared across advisor reports.
     *
     * @param  list<int>  $targetProgramIds
     * @return Collection<int, StudentSemesterStatus>
     */
    public function queryFilteredSemesterStatuses(
        ?int $periodId,
        array $targetProgramIds,
        ?string $advisorStatus,
        ?string $krsStatus,
        ?string $entryYear,
        ?int $lectureSystemId,
        ?string $statusFilter,
        ?string $dataStatus,
        ?int $employeeId,
    ): Collection {
        $lectureSystemName = $lectureSystemId !== null && Schema::hasTable('ref_learning_systems')
            ? RefLearningSystem::query()->whereKey($lectureSystemId)->value('name')
            : null;

        $query = StudentSemesterStatus::query()
            ->with(['student.studyProgram', 'student.lectureSystem', 'advisorEmployee.homebaseProgram', 'academicPeriod'])
            ->when($periodId !== null, static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $periodId))
            ->whereHas('student', static function (Builder $q) use ($targetProgramIds, $entryYear, $lectureSystemId, $lectureSystemName): void {
                $q->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $inner): Builder => $inner->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $inner): Builder => $inner->whereRaw('1 = 0'))
                    ->when(filled($entryYear), static function (Builder $inner) use ($entryYear): void {
                        $yearInt = (int) $entryYear;
                        $inner->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                            $yr->where('cohort_year', $yearInt)
                                ->orWhere('entry_period_code', 'like', $entryYear.'%');
                        });
                    })
                    ->when($lectureSystemId !== null, static function (Builder $inner) use ($lectureSystemId, $lectureSystemName): void {
                        $inner->where(static function (Builder $ls) use ($lectureSystemId, $lectureSystemName): void {
                            $ls->where('lecture_system_id', $lectureSystemId);
                            if (filled($lectureSystemName)) {
                                $ls->orWhere('learning_system', $lectureSystemName);
                            }
                        });
                    });
            });

        if ($advisorStatus === 'assigned') {
            $query->whereNotNull('advisor_employee_id');
        } elseif ($advisorStatus === 'unassigned') {
            $query->whereNull('advisor_employee_id');
        }

        if ($employeeId !== null) {
            $query->where('advisor_employee_id', $employeeId);
        }

        if ($krsStatus !== null) {
            $query->where('krs_status', $krsStatus);
        }

        if ($statusFilter !== null) {
            $query->where('status', $statusFilter);
        }

        if ($dataStatus === 'valid') {
            $query->where('is_akm_mismatched', false)->where('is_exceeding_study_limit', false);
        } elseif ($dataStatus === 'akm_mismatch') {
            $query->where('is_akm_mismatched', true);
        } elseif ($dataStatus === 'exceeding_limit') {
            $query->where('is_exceeding_study_limit', true);
        }

        return $query
            ->get()
            ->sortBy(static fn (StudentSemesterStatus $row): string => (string) ($row->student?->nim ?? ''))
            ->values();
    }

    /**
     * Group academic-advisor students by assigned lecturer.
     *
     * @param  list<int>  $targetProgramIds
     * @return list<array<string, mixed>>
     */
    public function buildAcademicAdvisorGroups(?int $periodId, array $targetProgramIds, ?int $employeeId): array
    {
        $records = $this->queryFilteredSemesterStatuses(
            periodId: $periodId,
            targetProgramIds: $targetProgramIds,
            advisorStatus: 'assigned',
            krsStatus: null,
            entryYear: null,
            lectureSystemId: null,
            statusFilter: null,
            dataStatus: null,
            employeeId: $employeeId,
        );

        /** @var array<int, array<string, mixed>> $grouped */
        $grouped = [];

        foreach ($records as $record) {
            $employee = $record->advisorEmployee;
            if (! $employee instanceof Employee) {
                continue;
            }

            $empId = (int) $employee->getKey();
            if (! isset($grouped[$empId])) {
                $grouped[$empId] = [
                    'nip' => (string) ($employee->nip ?: $employee->nidn ?: '-'),
                    'name' => (string) $employee->full_name_with_titles,
                    'homebase' => (string) $employee->homebase_label,
                    'students' => [],
                ];
            }

            $student = $record->student;
            $rowNo = count($grouped[$empId]['students']) + 1;

            $grouped[$empId]['students'][] = [
                'no' => (string) $rowNo,
                'nim' => (string) ($student?->nim ?? '-'),
                'name' => (string) ($student?->full_name ?? '-'),
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'entry_year' => (string) ($student?->getCohortYear() ?? '-'),
                'status_short' => AcademicAdvisorService::statusShortCode((string) $record->status),
                'semester_number' => (string) ((int) $record->semester_number),
                'semester_credits' => (string) ((int) $record->semester_credits),
                'ips' => number_format((float) $record->ips, 2),
                'ipk' => number_format((float) $record->ipk, 2),
                'sk_number' => (string) ($record->advisor_sk_number ?: '-'),
                'sk_date' => $record->advisor_sk_date?->format('d-m-Y') ?? '-',
            ];
        }

        usort($grouped, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

        return array_values($grouped);
    }

    /**
     * Group thesis or proposal advised students by supervisor lecturer.
     *
     * @param  list<int>  $targetProgramIds
     * @return list<array<string, mixed>>
     */
    public function buildFinalProjectAdvisorGroups(string $guidanceType, ?int $periodId, array $targetProgramIds, ?int $employeeId): array
    {
        if (! Schema::hasTable('academic_final_projects')) {
            return [];
        }

        $query = FinalProject::query()
            ->with(['student.studyProgram', 'firstSupervisor', 'secondSupervisor'])
            ->when($periodId !== null, static fn (Builder $q): Builder => $q->where('academic_period_id', $periodId))
            ->whereHas('student', static function (Builder $q) use ($targetProgramIds): void {
                $q->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $inner): Builder => $inner->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $inner): Builder => $inner->whereRaw('1 = 0'));
            });

        if ($guidanceType === self::GUIDANCE_PROPOSAL_ADVISOR) {
            $query->where('status', FinalProjectStatus::ProposalSubmitted->value);
        }

        if ($employeeId !== null) {
            $query->where(static function (Builder $q) use ($employeeId): void {
                $q->where('first_supervisor_id', $employeeId)
                    ->orWhere('second_supervisor_id', $employeeId);
            });
        }

        $projects = $query->get();

        /** @var array<int, array<string, mixed>> $grouped */
        $grouped = [];

        foreach ($projects as $project) {
            $supervisors = array_filter([
                $project->firstSupervisor,
                $project->secondSupervisor,
            ]);

            foreach ($supervisors as $supervisor) {
                if ($employeeId !== null && (int) $supervisor->getKey() !== $employeeId) {
                    continue;
                }

                $empId = (int) $supervisor->getKey();
                if (! isset($grouped[$empId])) {
                    $grouped[$empId] = [
                        'nip' => (string) ($supervisor->nip ?: $supervisor->nidn ?: '-'),
                        'name' => (string) $supervisor->full_name_with_titles,
                        'homebase' => (string) $supervisor->homebase_label,
                        'students' => [],
                    ];
                }

                $student = $project->student;
                $rowNo = count($grouped[$empId]['students']) + 1;

                $grouped[$empId]['students'][] = [
                    'no' => (string) $rowNo,
                    'nim' => (string) ($student?->nim ?? '-'),
                    'name' => (string) ($student?->full_name ?? '-'),
                    'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                    'entry_year' => (string) ($student?->getCohortYear() ?? '-'),
                    'status_short' => $student instanceof Student ? (string) ($student->status_code?->value ?? 'A') : 'A',
                    'semester_number' => (string) ((int) ($student?->current_semester ?? 1)),
                    'semester_credits' => (string) ((int) ($student?->semester_credits ?? 0)),
                    'ips' => '0.00',
                    'ipk' => number_format((float) ($student?->gpa ?? 0.00), 2),
                    'sk_number' => '-',
                    'sk_date' => $project->approved_at?->format('d-m-Y') ?? '-',
                ];
            }
        }

        usort($grouped, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

        return array_values($grouped);
    }
}
