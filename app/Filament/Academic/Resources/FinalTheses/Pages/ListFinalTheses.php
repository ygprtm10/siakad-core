<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Pages\Reports\FinalThesisExamGradesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisExamScheduleReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisListReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisMinutesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisStudentRecapReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisSupervisionReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisTotalStudentsReportPage;
use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Tugas Akhir > Daftar Tugas Akhir
 * (slug: list-ta).
 *
 * Registers ALL header actions unconditionally:
 * 1. Green + Tambah (-> CreateFinalThesis)
 * 2. Cyan Cetak dropdown forwarding active filters in new tabs to the 6 Laporan > Tingkat Akhir pages
 */
class ListFinalTheses extends ListRecords
{
    protected static string $resource = FinalThesisResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.subheading');
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('academic.final_theses.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => FinalThesisResource::canCreate())
                ->url(static fn (): string => FinalThesisResource::getUrl('create', panel: 'academic')),

            ActionGroup::make([
                Action::make('printList')
                    ->label(__('academic.final_theses.actions.print_list'))
                    ->icon(Heroicon::OutlinedTableCells)
                    ->url(fn (): string => FinalThesisListReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printSupervisions')
                    ->label(__('academic.final_theses.actions.print_supervisions'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->url(fn (): string => FinalThesisSupervisionReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printExamSchedules')
                    ->label(__('academic.final_theses.actions.print_exam_schedules'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->url(fn (): string => FinalThesisExamScheduleReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printStudentRecap')
                    ->label(__('academic.final_theses.actions.print_student_recap'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->url(fn (): string => FinalThesisStudentRecapReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printMinutes')
                    ->label(__('academic.final_theses.actions.print_minutes'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => FinalThesisMinutesReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printExamGrades')
                    ->label(__('academic.final_theses.actions.print_exam_grades'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->url(fn (): string => FinalThesisExamGradesReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printTotalStudents')
                    ->label(__('academic.final_theses.actions.print_total_students'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->url(fn (): string => FinalThesisTotalStudentsReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.final_theses.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Extract active table filter values to forward cleanly to the 6 Laporan > Tingkat Akhir filter pages.
     *
     * @return array<string, string>
     */
    public function activeFilterQueryParams(): array
    {
        $filters = is_array($this->tableFilters) ? $this->tableFilters : [];

        return array_filter([
            'unit' => is_string($filters['unit']['value'] ?? null) ? trim($filters['unit']['value']) : null,
            'start_academic_period_id' => filled($filters['start_academic_period_id']['value'] ?? null)
                ? trim((string) $filters['start_academic_period_id']['value'])
                : null,
            'entry_period' => is_string($filters['entry_period']['value'] ?? null) ? trim($filters['entry_period']['value']) : null,
            'status' => is_string($filters['status']['value'] ?? null) ? trim($filters['status']['value']) : null,
            'stage' => is_string($filters['stage']['value'] ?? null) ? trim($filters['stage']['value']) : null,
        ], static fn (mixed $value): bool => is_string($value) && $value !== '');
    }
}
