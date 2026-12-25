<?php

namespace App\Filament\Academic\Resources\AcademicAdvisors\Pages;

use App\Filament\Academic\Pages\Reports\AdvisorDistributionReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorStudentsReportPage;
use App\Filament\Academic\Resources\AcademicAdvisors\AcademicAdvisorResource;
use App\Services\Academic\AcademicAdvisorExcelService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

/**
 * List page for SIM Akademik Perkuliahan > Administrasi > Pembimbing Akademik
 * (slug: list-mhspa, subtitle: Daftar Mahasiswa Bimbingan).
 *
 * Registers ALL header actions unconditionally (Aksi ActionGroup & Cetak ActionGroup)
 * with explicit panel: 'academic' on cross-page getUrl() calls.
 */
class ListAcademicAdvisors extends ListRecords
{
    protected static string $resource = AcademicAdvisorResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.academic_advisor.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.academic_advisor.subheading');
    }

    /**
     * Header actions registered unconditionally: Aksi (Import & Cetak) and Cetak (Daftar DPA & Distribusi DPA).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('importAdvisors')
                    ->label(__('academic.administrasi.academic_advisor.actions.import_advisors'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('success')
                    ->visible(static fn (): bool => AcademicAdvisorResource::canManage())
                    ->modalHeading(__('academic.administrasi.academic_advisor.modals.import.heading'))
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('academic.administrasi.academic_advisor.actions.import_submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action
                        ->color('success')
                        ->icon(Heroicon::OutlinedArrowUpTray))
                    ->modalCancelActionLabel(__('academic.administrasi.academic_advisor.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                    ->extraModalFooterActions([
                        Action::make('downloadAdvisorTemplate')
                            ->label(__('academic.administrasi.academic_advisor.actions.download_template'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('info')
                            ->url(static fn (): string => route('academic.advisors.template.download'))
                            ->openUrlInNewTab(),
                    ])
                    ->schema([
                        Callout::make(__('academic.administrasi.academic_advisor.modals.import.notice_title'))
                            ->info()
                            ->description(__('academic.administrasi.academic_advisor.modals.import.notice_body')),

                        FileUpload::make('excel_file')
                            ->label(__('academic.administrasi.academic_advisor.modals.import.file_label'))
                            ->disk('local')
                            ->directory('tmp-advisor-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                '.xlsx',
                                '.xls',
                            ])
                            ->maxSize(5120)
                            ->helperText(__('academic.administrasi.academic_advisor.modals.import.file_helper'))
                            ->required(),
                    ])
                    ->action(static function (array $data): void {
                        $relativePath = (string) ($data['excel_file'] ?? '');

                        if ($relativePath === '') {
                            return;
                        }

                        $absolutePath = Storage::disk('local')->path($relativePath);

                        try {
                            $result = app(AcademicAdvisorExcelService::class)->importAdvisors($absolutePath);
                        } finally {
                            Storage::disk('local')->delete($relativePath);
                        }

                        $errorSummary = $result['errors'] !== []
                            ? implode(' | ', array_slice($result['errors'], 0, 5))
                            : null;

                        $notification = Notification::make()
                            ->color($result['imported'] > 0 && $result['skipped'] === 0 ? 'success' : ($result['imported'] > 0 ? 'warning' : 'danger'))
                            ->title(__('academic.administrasi.academic_advisor.notifications.import_result', [
                                'imported' => $result['imported'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($errorSummary !== null) {
                            $notification->body($errorSummary);
                        }

                        $notification->send();
                    }),

                Action::make('printAdvisorList')
                    ->label(__('academic.administrasi.academic_advisor.actions.print_list'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn (): string => route('academic.reports.advisor-list', $this->currentFilterQueryParams()))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.administrasi.academic_advisor.actions.action_group'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),

            ActionGroup::make([
                Action::make('printDpaList')
                    ->label(__('academic.administrasi.academic_advisor.actions.print_dpa_list'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => AdvisorStudentsReportPage::getUrl($this->currentReportQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printDpaDistribution')
                    ->label(__('academic.administrasi.academic_advisor.actions.print_dpa_distribution'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->url(fn (): string => AdvisorDistributionReportPage::getUrl($this->currentReportQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.administrasi.academic_advisor.actions.print_group'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Collect currently active table filter values as query parameters for direct print (/academic/rep-mhspa).
     *
     * @return array<string, mixed>
     */
    public function currentFilterQueryParams(): array
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];

        return array_filter([
            'period_id' => $filters['ref_academic_period_id']['value'] ?? null,
            'unit' => $filters['unit_key']['value'] ?? null,
            'advisor_status' => $filters['advisor_status']['value'] ?? null,
            'krs_status' => $filters['krs_status']['value'] ?? null,
            'entry_year' => $filters['entry_year']['value'] ?? null,
            'lecture_system_id' => $filters['lecture_system_id']['value'] ?? null,
            'status' => $filters['status']['value'] ?? null,
            'data_status' => $filters['data_status']['value'] ?? null,
            'use_kop' => '1',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * Collect period_id & unit query parameters to prefill Laporan > Dosen filter pages.
     *
     * @return array<string, mixed>
     */
    public function currentReportQueryParams(): array
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];

        return array_filter([
            'period_id' => $filters['ref_academic_period_id']['value'] ?? null,
            'unit' => $filters['unit_key']['value'] ?? null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
