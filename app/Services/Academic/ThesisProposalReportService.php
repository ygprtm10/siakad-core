<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Reports\ThesisProposalListReportPage;
use App\Filament\Academic\Pages\Reports\ThesisProposalMinutesReportPage;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervisor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Logic-free report data builder and Excel exporter for SIM Akademik
 * Laporan > Tingkat Akhir:
 * - rep-beritaacaraajuta (Berita Acara Proposal TA)
 * - rep-proposalskripsi (Proposal Tugas Akhir)
 */
class ThesisProposalReportService
{
    public function __construct(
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
     * Build logic-free payload for Laporan > Tingkat Akhir > Berita Acara Proposal TA
     * (/academic/rep-beritaacaraajuta).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildMinutesReportData(array $filters): array
    {
        $thesisType = filled($filters['thesis_type'] ?? null)
            ? trim((string) $filters['thesis_type'])
            : ThesisProposal::TYPE_SKRIPSI;
        $unitKey = filled($filters['unit'] ?? null)
            ? trim((string) $filters['unit'])
            : $this->proposalService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $examDate = filled($filters['exam_date'] ?? null) ? trim((string) $filters['exam_date']) : null;
        $studentQuery = filled($filters['student_query'] ?? null) ? trim((string) $filters['student_query']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->proposalService->resolveLeafStudyProgramIds($unitKey);

        $query = ThesisProposal::query()
            ->with(['student.studyProgram.faculty', 'startAcademicPeriod', 'supervisors.lecturer'])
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
            ->orderByDesc('submission_date')
            ->orderByDesc('id');

        $proposals = $query->get();

        $sheets = [];
        $excelRows = [];

        foreach ($proposals as $index => $proposal) {
            $student = $proposal->student;
            if (! $student instanceof Student) {
                continue;
            }

            $supervisorRows = [];
            $supervisorNames = [];

            foreach ($proposal->supervisors as $supIndex => $supervisor) {
                $lecturerName = $supervisor->lecturer?->full_name_with_titles ?? '-';
                $roleLabel = __('academic.thesis_proposals.supervisor_role', ['number' => $supIndex + 1]);

                $supervisorRows[] = [
                    'no' => $supIndex + 1,
                    'role' => $roleLabel,
                    'name' => $lecturerName,
                    'nip' => (string) ($supervisor->lecturer?->nip ?: ($supervisor->lecturer?->nidn ?: '-')),
                ];
                $supervisorNames[] = ($supIndex + 1).'. '.$lecturerName;
            }

            $examDateCarbon = $proposal->exam_date ?? ($examDate !== null ? Carbon::parse($examDate) : null);
            $examDateDisplay = $this->proposalService->formatDateLong($examDateCarbon);
            $submissionDateDisplay = $this->proposalService->formatDateLong($proposal->submission_date);
            $typeLabel = ThesisProposalService::thesisTypeLabel((string) $proposal->thesis_type);
            $statusLabel = ThesisProposalService::proposalStatusLabel((string) $proposal->status);
            $primarySupervisorName = $supervisorRows[0]['name'] ?? '........................................';

            $sheets[] = [
                'is_last' => $index === $proposals->count() - 1,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'faculty' => (string) ($student->studyProgram?->faculty?->name ?? '-'),
                'entry_year' => $this->proposalService->formatStudentEntryYear($student),
                'thesis_type_label' => $typeLabel,
                'topic' => (string) $proposal->topic,
                'title' => (string) $proposal->title,
                'submission_date' => $submissionDateDisplay,
                'exam_date' => $examDateDisplay,
                'status_label' => $statusLabel,
                'supervisors' => $supervisorRows,
                'assessment_lines' => [1, 2, 3, 4],
                'signatures' => [
                    'chair_label' => __('academic.reports_final_level.thesis_proposal_minutes.signatures.chair'),
                    'chair_name' => '........................................',
                    'supervisor_label' => __('academic.reports_final_level.thesis_proposal_minutes.signatures.supervisor'),
                    'supervisor_name' => $primarySupervisorName,
                    'student_label' => __('academic.reports_final_level.thesis_proposal_minutes.signatures.student'),
                    'student_name' => (string) $student->full_name,
                ],
            ];

            $excelRows[] = [
                (string) ($index + 1),
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->formatted_name ?? '-'),
                $typeLabel,
                (string) $proposal->topic,
                (string) $proposal->title,
                $supervisorNames !== [] ? implode('; ', $supervisorNames) : __('academic.thesis_proposals.unassigned_supervisor'),
                $examDateDisplay,
                $statusLabel,
            ];
        }

        return [
            'title' => __('academic.reports_final_level.thesis_proposal_minutes.report_title'),
            'orientation' => 'portrait',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => ThesisProposalMinutesReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'thesis_type' => ThesisProposalService::thesisTypeLabel($thesisType),
                'unit' => $this->proposalService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports_final_level.thesis_proposal_minutes.placeholders.all_entry_years'),
                'status' => $status !== null
                    ? ThesisProposalService::proposalStatusLabel($status)
                    : __('academic.reports.common.placeholders.all'),
                'exam_date' => $examDate !== null
                    ? $this->proposalService->formatDateLong(Carbon::parse($examDate))
                    : '-',
            ],
            'sheets' => $sheets,
            'excel_headers' => [
                __('academic.reports_final_level.thesis_proposal_list.columns.no'),
                __('academic.reports_final_level.thesis_proposal_list.columns.nim'),
                __('academic.reports_final_level.thesis_proposal_list.columns.student_name'),
                __('academic.reports_final_level.thesis_proposal_list.columns.study_program'),
                __('academic.reports_final_level.thesis_proposal_minutes.fields.thesis_type'),
                __('academic.reports_final_level.thesis_proposal_list.columns.topic'),
                __('academic.reports_final_level.thesis_proposal_list.columns.title'),
                __('academic.reports_final_level.thesis_proposal_list.columns.supervisors'),
                __('academic.reports_final_level.thesis_proposal_minutes.fields.exam_date'),
                __('academic.reports_final_level.thesis_proposal_list.columns.status'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'berita-acara-proposal-ta',
        ];
    }

    /**
     * Build logic-free payload for Laporan > Tingkat Akhir > Proposal Tugas Akhir
     * (/academic/rep-proposalskripsi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildProposalListReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? trim((string) $filters['unit'])
            : $this->proposalService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $status = filled($filters['status'] ?? null) ? trim((string) $filters['status']) : null;
        $supervisorStatus = filled($filters['supervisor_status'] ?? null) ? trim((string) $filters['supervisor_status']) : null;
        $thesisType = filled($filters['thesis_type'] ?? null) ? trim((string) $filters['thesis_type']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->proposalService->resolveLeafStudyProgramIds($unitKey);

        $query = ThesisProposal::query()
            ->with(['student.studyProgram', 'supervisors.lecturer'])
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
            ->when($thesisType !== null, static fn (Builder $q): Builder => $q->where('thesis_type', $thesisType))
            ->when($status !== null, static fn (Builder $q): Builder => $q->where('status', $status))
            ->when($supervisorStatus === 'assigned', static fn (Builder $q): Builder => $q->has('supervisors'))
            ->when($supervisorStatus === 'unassigned', static fn (Builder $q): Builder => $q->doesntHave('supervisors'))
            ->orderByDesc('submission_date')
            ->orderByDesc('id');

        $proposals = $query->get();

        $rows = [];
        $excelRows = [];

        foreach ($proposals as $index => $proposal) {
            $student = $proposal->student;
            if (! $student instanceof Student) {
                continue;
            }

            $supervisorLines = [];
            foreach ($proposal->supervisors as $supIndex => $supervisor) {
                /** @var ThesisProposalSupervisor $supervisor */
                $supervisorLines[] = ($supIndex + 1).'. '.($supervisor->lecturer?->full_name_with_titles ?? '-');
            }

            $supervisorsDisplay = $supervisorLines !== []
                ? implode("\n", $supervisorLines)
                : __('academic.thesis_proposals.unassigned_supervisor');
            $supervisorsFlat = $supervisorLines !== []
                ? implode('; ', $supervisorLines)
                : __('academic.thesis_proposals.unassigned_supervisor');

            $entryYearDisplay = $this->proposalService->formatStudentEntryYear($student);
            $submissionDateDisplay = $this->proposalService->formatDateShort($proposal->submission_date);
            $statusLabel = ThesisProposalService::proposalStatusLabel((string) $proposal->status);

            $rows[] = [
                'no' => $index + 1,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'entry_year' => $entryYearDisplay,
                'topic' => (string) $proposal->topic,
                'title' => (string) $proposal->title,
                'supervisors_lines' => $supervisorLines,
                'supervisors_display' => $supervisorsDisplay,
                'has_supervisors' => $supervisorLines !== [],
                'submission_date' => $submissionDateDisplay,
                'status_label' => $statusLabel,
            ];

            $excelRows[] = [
                (string) ($index + 1),
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->formatted_name ?? '-'),
                $entryYearDisplay,
                (string) $proposal->topic,
                (string) $proposal->title,
                $supervisorsFlat,
                $submissionDateDisplay,
                $statusLabel,
            ];
        }

        $supervisorFilterOptions = ThesisProposalService::supervisorFilterOptions();

        return [
            'title' => __('academic.reports_final_level.thesis_proposal_list.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => ThesisProposalListReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'unit' => $this->proposalService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports.common.placeholders.all'),
                'status' => $status !== null
                    ? ThesisProposalService::proposalStatusLabel($status)
                    : __('academic.reports.common.placeholders.all'),
                'supervisor_status' => $supervisorStatus !== null
                    ? ($supervisorFilterOptions[$supervisorStatus] ?? $supervisorStatus)
                    : __('academic.reports.common.placeholders.all'),
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('academic.reports_final_level.thesis_proposal_list.columns.no'),
                __('academic.reports_final_level.thesis_proposal_list.columns.nim'),
                __('academic.reports_final_level.thesis_proposal_list.columns.student_name'),
                __('academic.reports_final_level.thesis_proposal_list.columns.study_program'),
                __('academic.reports_final_level.thesis_proposal_list.columns.entry_year'),
                __('academic.reports_final_level.thesis_proposal_list.columns.topic'),
                __('academic.reports_final_level.thesis_proposal_list.columns.title'),
                __('academic.reports_final_level.thesis_proposal_list.columns.supervisors'),
                __('academic.reports_final_level.thesis_proposal_list.columns.submission_date'),
                __('academic.reports_final_level.thesis_proposal_list.columns.status'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'daftar-proposal-tugas-akhir',
        ];
    }
}
