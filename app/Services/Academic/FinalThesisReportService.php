<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Reports\FinalThesisExamGradesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisExamScheduleReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisListReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisMinutesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisStudentRecapReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisSupervisionReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisTotalStudentsReportPage;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisMember;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervision;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Logic-free report data builder and Excel exporter for the 6 SIM Akademik
 * Laporan > Tingkat Akhir final thesis reports:
 * - rep-skripsi (Daftar Tugas Akhir)
 * - rep-bimbinganta (Bimbingan TA)
 * - rep-jadwalujita (Jadwal Ujian Tugas Akhir)
 * - rep-mhsskripsi (Rekap Mahasiswa Tugas Akhir)
 * - rep-beritaacarata (Berita Acara TA)
 * - rep-nilaiujiskripsi (Nilai Uji Tugas Akhir)
 */
class FinalThesisReportService
{
    public function __construct(
        public readonly FinalThesisService $thesisService,
        public readonly ThesisProposalService $proposalService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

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
     * 1. Build logic-free payload for Laporan > Tingkat Akhir > Daftar Tugas Akhir (/academic/rep-skripsi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildFinalThesisListReport(array $filters): array
    {
        $periodId = is_numeric($filters['start_academic_period_id'] ?? null)
            ? (int) $filters['start_academic_period_id']
            : null;
        $unitKey = filled($filters['unit'] ?? null)
            ? trim((string) $filters['unit'])
            : $this->thesisService->resolveDefaultUnitKey();
        $entryPeriods = $this->normalizeArrayFilter($filters['entry_periods'] ?? $filters['entry_period'] ?? []);
        $thesisType = filled($filters['thesis_type'] ?? null) ? trim((string) $filters['thesis_type']) : null;
        $stage = filled($filters['stage'] ?? null) ? trim((string) $filters['stage']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->thesisService->resolveLeafStudyProgramIds($unitKey);

        $query = FinalThesis::query()
            ->with(['student.studyProgram', 'student.entryPeriod', 'startAcademicPeriod', 'advisors.lecturer', 'examiners.lecturer'])
            ->whereHas('student', function (Builder $studentBuilder) use ($targetProgramIds, $entryPeriods): void {
                $studentBuilder->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'));

                if ($entryPeriods !== []) {
                    $this->thesisService->applyEntryPeriodFilter($studentBuilder, $entryPeriods);
                }
            })
            ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
            ->when($thesisType !== null, static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
            ->when($stage !== null, static fn (Builder $q): Builder => $q->where('current_stage_name', $stage))
            ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
            ->orderByDesc('submission_date')
            ->orderByDesc('id');

        $theses = $query->get();

        $rows = [];
        $excelRows = [];

        foreach ($theses as $index => $thesis) {
            $student = $thesis->student;
            if (! $student instanceof Student) {
                continue;
            }

            $advisorLines = $this->formatMemberLines($thesis->advisors->all());
            $examinerLines = $this->formatMemberLines($thesis->examiners->all());
            $plainTitle = $this->thesisService->sanitizePlainTitle($thesis->title);
            $typeLabel = FinalThesisService::thesisTypeLabel((string) $thesis->thesis_type);
            $statusLabel = FinalThesisService::statusLabel((string) $thesis->status);
            $gradeDisplay = $this->thesisService->formatGradeDisplay($thesis) ?? __('academic.final_theses.missing_grade');
            $entryPeriodLabel = $this->thesisService->formatStudentEntryPeriodLabel($student);

            $rows[] = [
                'no' => $index + 1,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'entry_period' => $entryPeriodLabel,
                'thesis_type' => $typeLabel,
                'title' => $plainTitle,
                'advisor_lines' => $advisorLines,
                'examiner_lines' => $examinerLines,
                'stage' => (string) ($thesis->current_stage_name ?: '-'),
                'grade' => $gradeDisplay,
                'has_grade' => $this->thesisService->formatGradeDisplay($thesis) !== null,
                'status_label' => $statusLabel,
                'is_rule_changed' => (bool) $thesis->is_rule_changed,
            ];

            $excelRows[] = [
                (string) ($index + 1),
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->formatted_name ?? '-'),
                $entryPeriodLabel,
                $typeLabel,
                $plainTitle,
                $advisorLines !== [] ? implode('; ', $advisorLines) : '-',
                $examinerLines !== [] ? implode('; ', $examinerLines) : '-',
                (string) ($thesis->current_stage_name ?: '-'),
                $gradeDisplay,
                $statusLabel,
            ];
        }

        $periodName = $periodId !== null
            ? (string) (AcademicPeriod::query()->whereKey($periodId)->value('name') ?? '-')
            : __('academic.reports.common.placeholders.all');

        $entryPeriodOptions = $this->thesisService->getEntryPeriodOptions();
        $entryPeriodLabels = array_map(
            fn (string $code): string => $entryPeriodOptions[$code] ?? $this->thesisService->formatPeriodCodeFallback($code),
            $entryPeriods,
        );

        return [
            'title' => __('academic.reports_final_level.final_thesis_list.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => FinalThesisListReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'start_period' => $periodName,
                'unit' => $this->thesisService->resolveUnitLabel($unitKey),
                'entry_periods' => $entryPeriodLabels !== []
                    ? implode(', ', $entryPeriodLabels)
                    : __('academic.reports.common.placeholders.all'),
                'thesis_type' => $thesisType !== null
                    ? FinalThesisService::thesisTypeLabel($thesisType)
                    : __('academic.reports_final_level.final_thesis_list.placeholders.all_types'),
                'stage' => $stage ?: __('academic.reports_final_level.final_thesis_list.placeholders.all_stages'),
                'status' => $status !== null
                    ? FinalThesisService::statusLabel($status)
                    : __('academic.reports_final_level.final_thesis_list.placeholders.all_statuses'),
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('academic.reports_final_level.final_thesis_list.columns.no'),
                __('academic.reports_final_level.final_thesis_list.columns.nim'),
                __('academic.reports_final_level.final_thesis_list.columns.student_name'),
                __('academic.reports_final_level.final_thesis_list.columns.study_program'),
                __('academic.reports_final_level.final_thesis_list.columns.entry_period'),
                __('academic.reports_final_level.final_thesis_list.columns.thesis_type'),
                __('academic.reports_final_level.final_thesis_list.columns.title'),
                __('academic.reports_final_level.final_thesis_list.columns.advisors'),
                __('academic.reports_final_level.final_thesis_list.columns.examiners'),
                __('academic.reports_final_level.final_thesis_list.columns.stage'),
                __('academic.reports_final_level.final_thesis_list.columns.grade'),
                __('academic.reports_final_level.final_thesis_list.columns.status'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'daftar-tugas-akhir',
        ];
    }

    /**
     * 2. Build logic-free payload for Laporan > Tingkat Akhir > Bimbingan TA (/academic/rep-bimbinganta).
     * Switches cleanly between Proposal (thesis_proposals + thesis_proposal_supervisions) and Tugas Akhir (final_theses).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSupervisionReport(array $filters): array
    {
        $studyProgramId = is_numeric($filters['study_program_id'] ?? null)
            ? (int) $filters['study_program_id']
            : null;
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $reportType = filled($filters['report_type'] ?? null) ? trim((string) $filters['report_type']) : 'proposal';
        if (! in_array($reportType, ['proposal', 'thesis'], true)) {
            $reportType = 'proposal';
        }
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $studentQuery = filled($filters['student_query'] ?? null) ? trim((string) $filters['student_query']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $rows = [];
        $excelRows = [];

        if ($reportType === 'proposal') {
            $proposals = ThesisProposal::query()
                ->with(['student.studyProgram', 'supervisors.lecturer', 'supervisions.lecturer'])
                ->whereHas('student', static function (Builder $studentBuilder) use ($studyProgramId, $entryYear, $studentQuery): void {
                    $studentBuilder->withoutUnitScope()
                        ->when($studyProgramId !== null && $studyProgramId > 0, static fn (Builder $q): Builder => $q->where('study_program_id', $studyProgramId))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        })
                        ->when($studentQuery !== null, static function (Builder $q) use ($studentQuery): void {
                            $like = '%'.$studentQuery.'%';
                            $q->where(static function (Builder $match) use ($like): void {
                                $match->where('nim', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                            });
                        });
                })
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->orderByDesc('submission_date')
                ->orderByDesc('id')
                ->get();

            $no = 1;
            foreach ($proposals as $proposal) {
                $student = $proposal->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $supervisorLines = [];
                foreach ($proposal->supervisors as $idx => $supervisor) {
                    /** @var ThesisProposalSupervisor $supervisor */
                    $supervisorLines[] = ($idx + 1).'. '.($supervisor->lecturer?->full_name_with_titles ?? '-');
                }

                $supervisions = $proposal->supervisions;
                $statusLabel = ThesisProposalService::proposalStatusLabel((string) $proposal->status);

                if ($supervisions->isEmpty()) {
                    $rows[] = [
                        'no' => $no,
                        'nim' => (string) $student->nim,
                        'student_name' => (string) $student->full_name,
                        'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                        'title' => (string) $proposal->title,
                        'advisor_lines' => $supervisorLines,
                        'session_number' => '-',
                        'supervision_date' => '-',
                        'topic' => __('academic.reports_final_level.final_thesis_supervisions.no_sessions'),
                        'approval_label' => '-',
                        'status_label' => $statusLabel,
                    ];

                    $excelRows[] = [
                        (string) $no,
                        (string) $student->nim,
                        (string) $student->full_name,
                        (string) ($student->studyProgram?->formatted_name ?? '-'),
                        (string) $proposal->title,
                        $supervisorLines !== [] ? implode('; ', $supervisorLines) : '-',
                        '-',
                        '-',
                        __('academic.reports_final_level.final_thesis_supervisions.no_sessions'),
                        $statusLabel,
                    ];
                    $no++;

                    continue;
                }

                foreach ($supervisions as $session) {
                    /** @var ThesisProposalSupervision $session */
                    $sessionAdvisor = $session->lecturer?->full_name_with_titles;
                    $advisorDisplay = filled($sessionAdvisor) ? [$sessionAdvisor] : $supervisorLines;
                    $dateStr = $this->thesisService->formatDateShort($session->supervision_date);
                    $approvalStr = $session->is_approved
                        ? __('academic.reports_final_level.final_thesis_supervisions.approved_yes')
                        : __('academic.reports_final_level.final_thesis_supervisions.approved_no');

                    $rows[] = [
                        'no' => $no,
                        'nim' => (string) $student->nim,
                        'student_name' => (string) $student->full_name,
                        'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                        'title' => (string) $proposal->title,
                        'advisor_lines' => $advisorDisplay,
                        'session_number' => (string) $session->supervision_number,
                        'supervision_date' => $dateStr,
                        'topic' => (string) $session->topic,
                        'approval_label' => $approvalStr,
                        'status_label' => $statusLabel,
                    ];

                    $excelRows[] = [
                        (string) $no,
                        (string) $student->nim,
                        (string) $student->full_name,
                        (string) ($student->studyProgram?->formatted_name ?? '-'),
                        (string) $proposal->title,
                        $advisorDisplay !== [] ? implode('; ', $advisorDisplay) : '-',
                        (string) $session->supervision_number,
                        $dateStr,
                        (string) $session->topic,
                        $statusLabel,
                    ];
                    $no++;
                }
            }
        } else {
            $theses = FinalThesis::query()
                ->with(['student.studyProgram', 'advisors.lecturer'])
                ->whereHas('student', static function (Builder $studentBuilder) use ($studyProgramId, $entryYear, $studentQuery): void {
                    $studentBuilder->withoutUnitScope()
                        ->when($studyProgramId !== null && $studyProgramId > 0, static fn (Builder $q): Builder => $q->where('study_program_id', $studyProgramId))
                        ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                            $yearInt = (int) $entryYear;
                            $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                                $yr->where('cohort_year', $yearInt)
                                    ->orWhere('entry_period_code', 'like', $entryYear.'%');
                            });
                        })
                        ->when($studentQuery !== null, static function (Builder $q) use ($studentQuery): void {
                            $like = '%'.$studentQuery.'%';
                            $q->where(static function (Builder $match) use ($like): void {
                                $match->where('nim', 'like', $like)
                                    ->orWhere('full_name', 'like', $like);
                            });
                        });
                })
                ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->get();

            foreach ($theses as $index => $thesis) {
                $student = $thesis->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $advisorLines = $this->formatMemberLines($thesis->advisors->all());
                $plainTitle = $this->thesisService->sanitizePlainTitle($thesis->title);
                $statusLabel = FinalThesisService::statusLabel((string) $thesis->status);
                $dateStr = $this->thesisService->formatDateShort($thesis->start_date);

                $rows[] = [
                    'no' => $index + 1,
                    'nim' => (string) $student->nim,
                    'student_name' => (string) $student->full_name,
                    'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                    'title' => $plainTitle,
                    'advisor_lines' => $advisorLines,
                    'session_number' => '-',
                    'supervision_date' => $dateStr,
                    'topic' => (string) ($thesis->current_stage_name ?: $thesis->topic),
                    'approval_label' => $statusLabel,
                    'status_label' => $statusLabel,
                ];

                $excelRows[] = [
                    (string) ($index + 1),
                    (string) $student->nim,
                    (string) $student->full_name,
                    (string) ($student->studyProgram?->formatted_name ?? '-'),
                    $plainTitle,
                    $advisorLines !== [] ? implode('; ', $advisorLines) : '-',
                    '-',
                    $dateStr,
                    (string) ($thesis->current_stage_name ?: $thesis->topic),
                    $statusLabel,
                ];
            }
        }

        $program = $studyProgramId !== null
            ? StudyProgram::query()->withoutUnitScope()->find($studyProgramId)
            : null;
        $typeOptions = FinalThesisService::supervisionReportTypeOptions();

        return [
            'title' => __('academic.reports_final_level.final_thesis_supervisions.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => FinalThesisSupervisionReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'study_program' => $program instanceof StudyProgram
                    ? $program->formatted_name
                    : __('academic.reports.common.placeholders.all'),
                'entry_year' => $entryYear ?: __('academic.reports_final_level.final_thesis_supervisions.placeholders.all_entry_years'),
                'report_type' => $typeOptions[$reportType] ?? $reportType,
                'status' => $status !== null
                    ? ($reportType === 'proposal'
                        ? ThesisProposalService::proposalStatusLabel($status)
                        : FinalThesisService::statusLabel($status))
                    : __('academic.reports_final_level.final_thesis_supervisions.placeholders.all_statuses'),
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('academic.reports_final_level.final_thesis_supervisions.columns.no'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.nim'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.student_name'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.study_program'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.title'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.advisors'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.session'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.date'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.topic'),
                __('academic.reports_final_level.final_thesis_supervisions.columns.status'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'bimbingan-tugas-akhir',
        ];
    }

    /**
     * 3. Build logic-free payload for Laporan > Tingkat Akhir > Jadwal Ujian Tugas Akhir (/academic/rep-jadwalujita).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildExamScheduleReport(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? trim((string) $filters['unit'])
            : $this->thesisService->resolveDefaultUnitKey();
        $startDate = filled($filters['start_date'] ?? null) ? trim((string) $filters['start_date']) : null;
        $endDate = filled($filters['end_date'] ?? null) ? trim((string) $filters['end_date']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->thesisService->resolveLeafStudyProgramIds($unitKey);

        $theses = FinalThesis::query()
            ->with(['student.studyProgram', 'examRoom', 'advisors.lecturer', 'examiners.lecturer'])
            ->whereNotNull('exam_date')
            ->whereHas('student', static function (Builder $studentBuilder) use ($targetProgramIds): void {
                $studentBuilder->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'));
            })
            ->when($startDate !== null, static fn (Builder $q): Builder => $q->whereDate('exam_date', '>=', $startDate))
            ->when($endDate !== null, static fn (Builder $q): Builder => $q->whereDate('exam_date', '<=', $endDate))
            ->orderBy('exam_date')
            ->orderBy('exam_start_time')
            ->orderBy('id')
            ->get();

        $rows = [];
        $excelRows = [];

        foreach ($theses as $index => $thesis) {
            $student = $thesis->student;
            if (! $student instanceof Student) {
                continue;
            }

            $advisorLines = $this->formatMemberLines($thesis->advisors->all());
            $examinerLines = $this->formatMemberLines($thesis->examiners->all());
            $plainTitle = $this->thesisService->sanitizePlainTitle($thesis->title);
            $examDateStr = $this->thesisService->formatDateShort($thesis->exam_date);
            $timeRange = filled($thesis->exam_start_time) && filled($thesis->exam_end_time)
                ? sprintf('%s - %s', $thesis->exam_start_time, $thesis->exam_end_time)
                : (filled($thesis->exam_start_time) ? (string) $thesis->exam_start_time : '-');
            $roomLabel = $thesis->examRoom !== null
                ? trim(sprintf('%s %s', (string) $thesis->examRoom->code, (string) $thesis->examRoom->name))
                : '-';

            $rows[] = [
                'no' => $index + 1,
                'exam_date' => $examDateStr,
                'exam_time' => $timeRange,
                'room' => $roomLabel,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'title' => $plainTitle,
                'stage' => (string) ($thesis->current_stage_name ?: '-'),
                'advisor_lines' => $advisorLines,
                'examiner_lines' => $examinerLines,
            ];

            $excelRows[] = [
                (string) ($index + 1),
                $examDateStr,
                $timeRange,
                $roomLabel,
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->formatted_name ?? '-'),
                $plainTitle,
                (string) ($thesis->current_stage_name ?: '-'),
                $advisorLines !== [] ? implode('; ', $advisorLines) : '-',
                $examinerLines !== [] ? implode('; ', $examinerLines) : '-',
            ];
        }

        $dateRangeDisplay = match (true) {
            $startDate !== null && $endDate !== null => sprintf(
                '%s s.d. %s',
                $this->thesisService->formatDateLong(Carbon::parse($startDate)),
                $this->thesisService->formatDateLong(Carbon::parse($endDate)),
            ),
            $startDate !== null => $this->thesisService->formatDateLong(Carbon::parse($startDate)),
            $endDate !== null => $this->thesisService->formatDateLong(Carbon::parse($endDate)),
            default => __('academic.reports.common.placeholders.all'),
        };

        return [
            'title' => __('academic.reports_final_level.final_thesis_exam_schedules.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => FinalThesisExamScheduleReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'unit' => $this->thesisService->resolveUnitLabel($unitKey),
                'date_range' => $dateRangeDisplay,
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.no'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.exam_date'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.exam_time'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.room'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.nim'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.student_name'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.study_program'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.title'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.stage'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.advisors'),
                __('academic.reports_final_level.final_thesis_exam_schedules.columns.examiners'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'jadwal-ujian-tugas-akhir',
        ];
    }

    /**
     * 4. Build logic-free payload for Laporan > Tingkat Akhir > Rekap Mahasiswa Tugas Akhir (/academic/rep-mhsskripsi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentRecapReport(array $filters): array
    {
        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : null;
        $unitKey = filled($filters['unit'] ?? null)
            ? trim((string) $filters['unit'])
            : $this->thesisService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $thesisType = filled($filters['thesis_type'] ?? null)
            ? trim((string) $filters['thesis_type'])
            : FinalThesis::TYPE_SKRIPSI;
        $stage = filled($filters['stage'] ?? null) ? trim((string) $filters['stage']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->thesisService->resolveLeafStudyProgramIds($unitKey);

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('id', $targetProgramIds))
            ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get();

        $theses = FinalThesis::query()
            ->with('student:id,study_program_id,cohort_year,entry_period_code')
            ->whereHas('student', static function (Builder $studentBuilder) use ($targetProgramIds, $entryYear): void {
                $studentBuilder->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                    ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                        $yearInt = (int) $entryYear;
                        $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                            $yr->where('cohort_year', $yearInt)
                                ->orWhere('entry_period_code', 'like', $entryYear.'%');
                        });
                    });
            })
            ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
            ->when($thesisType !== '', static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
            ->when($stage !== null, static fn (Builder $q): Builder => $q->where('current_stage_name', $stage))
            ->get();

        $grouped = [];
        foreach ($theses as $thesis) {
            $pid = (int) ($thesis->student?->study_program_id ?? 0);
            if ($pid <= 0) {
                continue;
            }

            if (! isset($grouped[$pid])) {
                $grouped[$pid] = [
                    'active' => 0,
                    'completed' => 0,
                    'failed' => 0,
                    'cancelled' => 0,
                    'stages' => [],
                    'total' => 0,
                ];
            }

            $statusKey = (string) $thesis->status;
            if (array_key_exists($statusKey, $grouped[$pid])) {
                $grouped[$pid][$statusKey]++;
            }

            $stageLabel = (string) ($thesis->current_stage_name ?: '-');
            $grouped[$pid]['stages'][$stageLabel] = ($grouped[$pid]['stages'][$stageLabel] ?? 0) + 1;
            $grouped[$pid]['total']++;
        }

        $rows = [];
        $excelRows = [];
        $totals = [
            'active' => 0,
            'completed' => 0,
            'failed' => 0,
            'cancelled' => 0,
            'total' => 0,
        ];

        foreach ($programs as $index => $program) {
            $pid = (int) $program->getKey();
            $stats = $grouped[$pid] ?? [
                'active' => 0,
                'completed' => 0,
                'failed' => 0,
                'cancelled' => 0,
                'stages' => [],
                'total' => 0,
            ];

            $stageBreakdownLines = [];
            foreach ($stats['stages'] as $stageName => $count) {
                $stageBreakdownLines[] = sprintf('%s: %d', $stageName, $count);
            }

            $totals['active'] += $stats['active'];
            $totals['completed'] += $stats['completed'];
            $totals['failed'] += $stats['failed'];
            $totals['cancelled'] += $stats['cancelled'];
            $totals['total'] += $stats['total'];

            $rows[] = [
                'no' => $index + 1,
                'program_code' => (string) $program->code,
                'study_program' => $program->formatted_name,
                'active' => $stats['active'],
                'completed' => $stats['completed'],
                'failed' => $stats['failed'],
                'cancelled' => $stats['cancelled'],
                'stage_breakdown' => $stageBreakdownLines !== [] ? implode(', ', $stageBreakdownLines) : '-',
                'total' => $stats['total'],
            ];

            $excelRows[] = [
                (string) ($index + 1),
                (string) $program->code,
                $program->formatted_name,
                (string) $stats['active'],
                (string) $stats['completed'],
                (string) $stats['failed'],
                (string) $stats['cancelled'],
                $stageBreakdownLines !== [] ? implode('; ', $stageBreakdownLines) : '-',
                (string) $stats['total'],
            ];
        }

        if ($rows !== []) {
            $excelRows[] = [
                '',
                '',
                __('academic.reports_final_level.final_thesis_student_recap.total_label'),
                (string) $totals['active'],
                (string) $totals['completed'],
                (string) $totals['failed'],
                (string) $totals['cancelled'],
                '-',
                (string) $totals['total'],
            ];
        }

        $periodName = $periodId !== null
            ? (string) (AcademicPeriod::query()->whereKey($periodId)->value('name') ?? '-')
            : __('academic.reports.common.placeholders.all');

        return [
            'title' => __('academic.reports_final_level.final_thesis_student_recap.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => FinalThesisStudentRecapReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'academic_period' => $periodName,
                'unit' => $this->thesisService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports_final_level.final_thesis_student_recap.placeholders.all_entry_years'),
                'thesis_type' => FinalThesisService::thesisTypeLabel($thesisType),
                'stage' => $stage ?: __('academic.reports_final_level.final_thesis_student_recap.placeholders.all_stages'),
            ],
            'rows' => $rows,
            'totals' => $totals,
            'excel_headers' => [
                __('academic.reports_final_level.final_thesis_student_recap.columns.no'),
                __('academic.reports_final_level.final_thesis_student_recap.columns.code'),
                __('academic.reports_final_level.final_thesis_student_recap.columns.study_program'),
                __('academic.final_theses.statuses.active'),
                __('academic.final_theses.statuses.completed'),
                __('academic.final_theses.statuses.failed'),
                __('academic.final_theses.statuses.cancelled'),
                __('academic.reports_final_level.final_thesis_student_recap.columns.stage_breakdown'),
                __('academic.reports_final_level.final_thesis_student_recap.columns.total'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'rekap-mahasiswa-tugas-akhir',
        ];
    }

    /**
     * 5. Build logic-free payload for Laporan > Tingkat Akhir > Berita Acara TA (/academic/rep-beritaacarata).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildMinutesReport(array $filters): array
    {
        $thesisType = filled($filters['thesis_type'] ?? null)
            ? trim((string) $filters['thesis_type'])
            : FinalThesis::TYPE_SKRIPSI;
        $unitKey = filled($filters['unit'] ?? null)
            ? trim((string) $filters['unit'])
            : $this->thesisService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $examDate = filled($filters['exam_date'] ?? null) ? trim((string) $filters['exam_date']) : null;
        $studentQuery = filled($filters['student_query'] ?? null) ? trim((string) $filters['student_query']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->thesisService->resolveLeafStudyProgramIds($unitKey);

        $theses = FinalThesis::query()
            ->with(['student.studyProgram.faculty', 'startAcademicPeriod', 'examRoom', 'advisors.lecturer', 'examiners.lecturer'])
            ->where('thesis_type', $thesisType)
            ->whereHas('student', static function (Builder $studentBuilder) use ($targetProgramIds, $entryYear, $studentQuery): void {
                $studentBuilder->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                    ->when($entryYear !== null, static function (Builder $q) use ($entryYear): void {
                        $yearInt = (int) $entryYear;
                        $q->where(static function (Builder $yr) use ($entryYear, $yearInt): void {
                            $yr->where('cohort_year', $yearInt)
                                ->orWhere('entry_period_code', 'like', $entryYear.'%');
                        });
                    })
                    ->when($studentQuery !== null, static function (Builder $q) use ($studentQuery): void {
                        $like = '%'.$studentQuery.'%';
                        $q->where(static function (Builder $match) use ($like, $studentQuery): void {
                            $match->where('nim', 'like', $like)
                                ->orWhere('full_name', 'like', $like);

                            if (ctype_digit($studentQuery)) {
                                $match->orWhere('id', (int) $studentQuery);
                            }
                        });
                    });
            })
            ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
            ->when($examDate !== null, static fn (Builder $q): Builder => $q->whereDate('exam_date', $examDate))
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->get();

        $sheets = [];
        $excelRows = [];

        foreach ($theses as $index => $thesis) {
            $student = $thesis->student;
            if (! $student instanceof Student) {
                continue;
            }

            $advisorRows = $this->formatMemberSheetRows($thesis->advisors->all(), 'academic.final_theses.supervisor_role');
            $examinerRows = $this->formatMemberSheetRows($thesis->examiners->all(), 'academic.final_theses.examiner_role');
            $advisorNames = $this->formatMemberLines($thesis->advisors->all());
            $examinerNames = $this->formatMemberLines($thesis->examiners->all());
            $plainTitle = $this->thesisService->sanitizePlainTitle($thesis->title);

            $examDateCarbon = $thesis->exam_date ?? ($examDate !== null ? Carbon::parse($examDate) : null);
            $examDateDisplay = $this->thesisService->formatDateLong($examDateCarbon);
            $examTimeDisplay = filled($thesis->exam_start_time) && filled($thesis->exam_end_time)
                ? sprintf('%s - %s', $thesis->exam_start_time, $thesis->exam_end_time)
                : '-';
            $roomLabel = $thesis->examRoom !== null
                ? trim(sprintf('%s %s', (string) $thesis->examRoom->code, (string) $thesis->examRoom->name))
                : '-';
            $typeLabel = FinalThesisService::thesisTypeLabel((string) $thesis->thesis_type);
            $statusLabel = FinalThesisService::statusLabel((string) $thesis->status);

            $sheets[] = [
                'is_last' => $index === $theses->count() - 1,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'thesis_type_label' => $typeLabel,
                'stage' => (string) ($thesis->current_stage_name ?: '-'),
                'topic' => (string) $thesis->topic,
                'title' => $plainTitle,
                'exam_date' => $examDateDisplay,
                'exam_time' => $examTimeDisplay,
                'room' => $roomLabel,
                'status_label' => $statusLabel,
                'grade_display' => $this->thesisService->formatGradeDisplay($thesis) ?? '-',
                'advisors' => $advisorRows,
                'examiners' => $examinerRows,
                'assessment_lines' => [1, 2, 3, 4],
                'signatures' => [
                    'chair_label' => __('academic.reports_final_level.final_thesis_minutes.signatures.chair'),
                    'chair_name' => $examinerRows[0]['name'] ?? '........................................',
                    'supervisor_label' => __('academic.reports_final_level.final_thesis_minutes.signatures.supervisor'),
                    'supervisor_name' => $advisorRows[0]['name'] ?? '........................................',
                    'student_label' => __('academic.reports_final_level.final_thesis_minutes.signatures.student'),
                    'student_name' => (string) $student->full_name,
                ],
            ];

            $excelRows[] = [
                (string) ($index + 1),
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->formatted_name ?? '-'),
                $typeLabel,
                (string) ($thesis->current_stage_name ?: '-'),
                $plainTitle,
                $advisorNames !== [] ? implode('; ', $advisorNames) : '-',
                $examinerNames !== [] ? implode('; ', $examinerNames) : '-',
                $examDateDisplay,
                $statusLabel,
            ];
        }

        return [
            'title' => __('academic.reports_final_level.final_thesis_minutes.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => FinalThesisMinutesReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'thesis_type' => FinalThesisService::thesisTypeLabel($thesisType),
                'unit' => $this->thesisService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports_final_level.final_thesis_minutes.placeholders.all_entry_years'),
                'status' => $status !== null
                    ? FinalThesisService::statusLabel($status)
                    : __('academic.reports.common.placeholders.all'),
                'exam_date' => $examDate !== null
                    ? $this->thesisService->formatDateLong(Carbon::parse($examDate))
                    : '-',
            ],
            'sheets' => $sheets,
            'excel_headers' => [
                __('academic.reports_final_level.final_thesis_list.columns.no'),
                __('academic.reports_final_level.final_thesis_list.columns.nim'),
                __('academic.reports_final_level.final_thesis_list.columns.student_name'),
                __('academic.reports_final_level.final_thesis_list.columns.study_program'),
                __('academic.reports_final_level.final_thesis_minutes.fields.thesis_type'),
                __('academic.reports_final_level.final_thesis_list.columns.stage'),
                __('academic.reports_final_level.final_thesis_list.columns.title'),
                __('academic.reports_final_level.final_thesis_list.columns.advisors'),
                __('academic.reports_final_level.final_thesis_list.columns.examiners'),
                __('academic.reports_final_level.final_thesis_minutes.fields.exam_date'),
                __('academic.reports_final_level.final_thesis_list.columns.status'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'berita-acara-tugas-akhir',
        ];
    }

    /**
     * 6. Build logic-free payload for Laporan > Tingkat Akhir > Nilai Uji Tugas Akhir (/academic/rep-nilaiujiskripsi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildExamGradesReport(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? trim((string) $filters['unit'])
            : $this->thesisService->resolveDefaultUnitKey();
        $periodId = is_numeric($filters['start_academic_period_id'] ?? null)
            ? (int) $filters['start_academic_period_id']
            : null;
        $entryPeriods = $this->normalizeArrayFilter($filters['entry_period'] ?? []);
        $stage = filled($filters['stage'] ?? null) ? trim((string) $filters['stage']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->thesisService->resolveLeafStudyProgramIds($unitKey);

        $theses = FinalThesis::query()
            ->with(['student.studyProgram', 'student.entryPeriod', 'startAcademicPeriod', 'advisors.lecturer', 'examiners.lecturer'])
            ->whereHas('student', function (Builder $studentBuilder) use ($targetProgramIds, $entryPeriods): void {
                $studentBuilder->withoutUnitScope()
                    ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
                    ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'));

                if ($entryPeriods !== []) {
                    $this->thesisService->applyEntryPeriodFilter($studentBuilder, $entryPeriods);
                }
            })
            ->when($periodId !== null && $periodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $periodId))
            ->when($stage !== null, static fn (Builder $q): Builder => $q->where('current_stage_name', $stage))
            ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
            ->orderByDesc('submission_date')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        $excelRows = [];

        foreach ($theses as $index => $thesis) {
            $student = $thesis->student;
            if (! $student instanceof Student) {
                continue;
            }

            $advisorLines = $this->formatMemberLines($thesis->advisors->all());
            $examinerLines = $this->formatMemberLines($thesis->examiners->all());
            $plainTitle = $this->thesisService->sanitizePlainTitle($thesis->title);
            $scoreDisplay = $thesis->final_score !== null
                ? number_format((float) $thesis->final_score, 2, ',', '.')
                : '-';
            $gradeLetter = filled($thesis->grade_letter) ? (string) $thesis->grade_letter : '-';
            $statusLabel = FinalThesisService::statusLabel((string) $thesis->status);

            $rows[] = [
                'no' => $index + 1,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'title' => $plainTitle,
                'stage' => (string) ($thesis->current_stage_name ?: '-'),
                'advisor_lines' => $advisorLines,
                'examiner_lines' => $examinerLines,
                'final_score' => $scoreDisplay,
                'grade_letter' => $gradeLetter,
                'status_label' => $statusLabel,
            ];

            $excelRows[] = [
                (string) ($index + 1),
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->formatted_name ?? '-'),
                $plainTitle,
                (string) ($thesis->current_stage_name ?: '-'),
                $advisorLines !== [] ? implode('; ', $advisorLines) : '-',
                $examinerLines !== [] ? implode('; ', $examinerLines) : '-',
                $scoreDisplay,
                $gradeLetter,
                $statusLabel,
            ];
        }

        $periodName = $periodId !== null
            ? (string) (AcademicPeriod::query()->whereKey($periodId)->value('name') ?? '-')
            : __('academic.reports.common.placeholders.all');

        $entryPeriodOptions = $this->thesisService->getEntryPeriodOptions();
        $entryPeriodDisplay = $entryPeriods !== []
            ? implode(', ', array_map(
                fn (string $code): string => $entryPeriodOptions[$code] ?? $this->thesisService->formatPeriodCodeFallback($code),
                $entryPeriods,
            ))
            : __('academic.reports_final_level.final_thesis_exam_grades.placeholders.all_entry_periods');

        return [
            'title' => __('academic.reports_final_level.final_thesis_exam_grades.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => FinalThesisExamGradesReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'unit' => $this->thesisService->resolveUnitLabel($unitKey),
                'start_period' => $periodName,
                'entry_period' => $entryPeriodDisplay,
                'stage' => $stage ?: __('academic.reports_final_level.final_thesis_exam_grades.placeholders.all_stages'),
                'status' => $status !== null
                    ? FinalThesisService::statusLabel($status)
                    : __('academic.reports_final_level.final_thesis_exam_grades.placeholders.all_statuses'),
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('academic.reports_final_level.final_thesis_exam_grades.columns.no'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.nim'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.student_name'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.study_program'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.title'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.stage'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.advisors'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.examiners'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.numeric_score'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.grade_letter'),
                __('academic.reports_final_level.final_thesis_exam_grades.columns.status'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'nilai-uji-tugas-akhir',
        ];
    }

    /**
     * 7. Build logic-free payload for Laporan > Tingkat Akhir > Jumlah Mahasiswa Tugas Akhir (/academic/rep-totalmhsskripsi).
     * Aggregates total final-thesis students per Faculty & Study Program for the selected academic period.
     *
     * @return array<string, mixed>
     */
    public function buildTotalStudentsReport(int $academicPeriodId, bool $useKop = true): array
    {
        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->with('faculty')
            ->orderBy('faculty_id')
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get();

        $theses = FinalThesis::query()
            ->with('student:id,study_program_id')
            ->when($academicPeriodId > 0, static fn (Builder $q): Builder => $q->where('start_academic_period_id', $academicPeriodId))
            ->get(['id', 'student_id', 'status']);

        $countsByProgram = [];
        foreach ($theses as $thesis) {
            $programId = (int) ($thesis->student?->study_program_id ?? 0);
            if ($programId <= 0) {
                continue;
            }

            if (! isset($countsByProgram[$programId])) {
                $countsByProgram[$programId] = [
                    'active' => 0,
                    'completed' => 0,
                    'failed' => 0,
                    'cancelled' => 0,
                    'total' => 0,
                ];
            }

            $statusKey = (string) $thesis->status;
            if (array_key_exists($statusKey, $countsByProgram[$programId])) {
                $countsByProgram[$programId][$statusKey]++;
            }

            $countsByProgram[$programId]['total']++;
        }

        $facultyGroups = [];
        $excelRows = [];
        $totals = [
            'active' => 0,
            'completed' => 0,
            'failed' => 0,
            'cancelled' => 0,
            'total' => 0,
        ];
        $rowNumber = 1;

        foreach ($programs as $program) {
            $facultyKey = (int) ($program->faculty_id ?? 0);
            $facultyName = (string) ($program->faculty?->name ?? __('academic.reports_final_level.final_thesis_total_students.no_faculty'));

            if (! isset($facultyGroups[$facultyKey])) {
                $facultyGroups[$facultyKey] = [
                    'faculty_name' => $facultyName,
                    'rows' => [],
                    'subtotal' => [
                        'active' => 0,
                        'completed' => 0,
                        'failed' => 0,
                        'cancelled' => 0,
                        'total' => 0,
                    ],
                ];
            }

            $stats = $countsByProgram[(int) $program->getKey()] ?? [
                'active' => 0,
                'completed' => 0,
                'failed' => 0,
                'cancelled' => 0,
                'total' => 0,
            ];

            foreach (['active', 'completed', 'failed', 'cancelled', 'total'] as $metric) {
                $facultyGroups[$facultyKey]['subtotal'][$metric] += $stats[$metric];
                $totals[$metric] += $stats[$metric];
            }

            $facultyGroups[$facultyKey]['rows'][] = [
                'no' => $rowNumber,
                'program_code' => (string) $program->code,
                'study_program' => $program->formatted_name,
                'active' => $stats['active'],
                'completed' => $stats['completed'],
                'failed' => $stats['failed'],
                'cancelled' => $stats['cancelled'],
                'total' => $stats['total'],
            ];

            $excelRows[] = [
                (string) $rowNumber,
                $facultyName,
                (string) $program->code,
                $program->formatted_name,
                (string) $stats['active'],
                (string) $stats['completed'],
                (string) $stats['failed'],
                (string) $stats['cancelled'],
                (string) $stats['total'],
            ];

            $rowNumber++;
        }

        if ($excelRows !== []) {
            $excelRows[] = [
                '',
                '',
                '',
                __('academic.reports_final_level.final_thesis_total_students.total_label'),
                (string) $totals['active'],
                (string) $totals['completed'],
                (string) $totals['failed'],
                (string) $totals['cancelled'],
                (string) $totals['total'],
            ];
        }

        $periodName = $academicPeriodId > 0
            ? (string) (AcademicPeriod::query()->whereKey($academicPeriodId)->value('name') ?? '-')
            : __('academic.reports.common.placeholders.all');

        return [
            'title' => __('academic.reports_final_level.final_thesis_total_students.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => FinalThesisTotalStudentsReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'academic_period' => $periodName,
            ],
            'faculty_groups' => array_values($facultyGroups),
            'totals' => $totals,
            'excel_headers' => [
                __('academic.reports_final_level.final_thesis_total_students.columns.no'),
                __('academic.reports_final_level.final_thesis_total_students.columns.faculty'),
                __('academic.reports_final_level.final_thesis_total_students.columns.code'),
                __('academic.reports_final_level.final_thesis_total_students.columns.study_program'),
                __('academic.final_theses.statuses.active'),
                __('academic.final_theses.statuses.completed'),
                __('academic.final_theses.statuses.failed'),
                __('academic.final_theses.statuses.cancelled'),
                __('academic.reports_final_level.final_thesis_total_students.columns.total'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'jumlah-mahasiswa-tugas-akhir',
        ];
    }

    /**
     * Format numbered member lines ("1. Dr. Nama Dosen").
     *
     * @param  list<FinalThesisMember>  $members
     * @return list<string>
     */
    public function formatMemberLines(array $members): array
    {
        $lines = [];
        foreach (array_values($members) as $idx => $member) {
            $lines[] = ($idx + 1).'. '.($member->lecturer?->full_name_with_titles ?? '-');
        }

        return $lines;
    }

    /**
     * Format member table rows for Berita Acara TA sheets.
     *
     * @param  list<FinalThesisMember>  $members
     * @return list<array{no: int, role: string, name: string, nip: string}>
     */
    public function formatMemberSheetRows(array $members, string $roleTranslationKey): array
    {
        $rows = [];
        foreach (array_values($members) as $idx => $member) {
            $rows[] = [
                'no' => $idx + 1,
                'role' => __($roleTranslationKey, ['number' => $idx + 1]),
                'name' => (string) ($member->lecturer?->full_name_with_titles ?? '-'),
                'nip' => (string) ($member->lecturer?->nip ?: ($member->lecturer?->nidn ?: '-')),
            ];
        }

        return $rows;
    }

    /**
     * Normalize single, comma-separated, or array query filter values into a clean list of strings.
     *
     * @return list<string>
     */
    public function normalizeArrayFilter(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(
                array_map(static fn (mixed $v): string => trim((string) $v), $raw),
                static fn (string $v): bool => $v !== '',
            ));
        }

        if (is_string($raw) && trim($raw) !== '') {
            return array_values(array_filter(
                array_map(static fn (string $v): string => trim($v), explode(',', $raw)),
                static fn (string $v): bool => $v !== '',
            ));
        }

        return [];
    }
}
