<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Pages\Reports\SupportingActivityReportPage;
use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Services\Academic\SupportingActivityService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * List page for SIM Akademik Perkuliahan > Kegiatan Pendukung (slug: list-kkn).
 *
 * Registers ALL header actions unconditionally:
 * 1. Green + Tambah -> CreateSupportingActivity
 * 2. Primary Cetak -> Laporan > Perkuliahan > Kegiatan Pendukung (panel: 'academic', forwarding active filters)
 * 3. Cyan Import -> Modal Import Kegiatan Pendukung (4-sheet .xlsx download + import)
 */
class ListSupportingActivities extends ListRecords
{
    protected static string $resource = SupportingActivityResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.list_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('supporting_activity.list_subheading');
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('supporting_activity.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => SupportingActivityResource::canCreate()),

            Action::make('printReport')
                ->label(__('supporting_activity.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->visible(static fn (): bool => SupportingActivityResource::canViewAny())
                ->url(fn (): string => SupportingActivityReportPage::getUrl(
                    $this->currentReportQueryParams(),
                    panel: 'academic',
                ))
                ->openUrlInNewTab(),

            Action::make('importActivities')
                ->label(__('supporting_activity.actions.import'))
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->color('info')
                ->visible(static fn (): bool => SupportingActivityResource::canManage())
                ->modalHeading(__('supporting_activity.import_modal.heading'))
                ->modalWidth('xl')
                ->modalSubmitActionLabel(__('supporting_activity.import_modal.submit'))
                ->modalSubmitAction(static fn (Action $action): Action => $action
                    ->color('info')
                    ->icon(Heroicon::OutlinedCloudArrowUp))
                ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                ->extraModalFooterActions([
                    Action::make('downloadImportTemplate')
                        ->label(__('supporting_activity.actions.download_template'))
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('gray')
                        ->url(static fn (): string => route('academic.supporting-activities.template-import'))
                        ->openUrlInNewTab(),
                ])
                ->schema([
                    FileUpload::make('file')
                        ->label(__('supporting_activity.import_modal.file_label'))
                        ->disk('local')
                        ->directory('tmp-supporting-activity-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            '.xlsx',
                            '.xls',
                        ])
                        ->maxSize(5120)
                        ->helperText(__('supporting_activity.import_modal.file_helper'))
                        ->required(),

                    Callout::make(__('supporting_activity.import_modal.info_title'))
                        ->info()
                        ->icon(Heroicon::OutlinedInformationCircle)
                        ->description(static fn (): HtmlString => new HtmlString(
                            e(__('supporting_activity.import_modal.info_prefix'))
                            .' <a href="'.e(route('academic.supporting-activities.template-import')).'" target="_blank" rel="noopener noreferrer" style="font-weight: 700; text-decoration: underline;">'
                            .e(__('supporting_activity.import_modal.info_download_link'))
                            .'</a> '
                            .e(__('supporting_activity.import_modal.info_suffix')),
                        )),
                ])
                ->action(function (array $data): void {
                    abort_unless(SupportingActivityResource::canManage(), 403);

                    $relativePath = (string) ($data['file'] ?? '');
                    if ($relativePath === '') {
                        return;
                    }

                    $absolutePath = Storage::disk('local')->path($relativePath);

                    try {
                        $result = app(SupportingActivityService::class)->importFromExcel($absolutePath);
                    } finally {
                        Storage::disk('local')->delete($relativePath);
                    }

                    $this->resetTable();

                    $hasChanges = ($result['activities_created'] + $result['participants_added'] + $result['supervisors_added']) > 0;

                    Notification::make()
                        ->color($hasChanges ? 'success' : 'warning')
                        ->title(__('supporting_activity.notifications.import_result', [
                            'activities' => $result['activities_created'],
                            'participants' => $result['participants_added'],
                            'supervisors' => $result['supervisors_added'],
                            'skipped' => $result['skipped'],
                        ]))
                        ->send();
                }),
        ];
    }

    /**
     * Collect active list table filters forwarded to Laporan > Perkuliahan > Kegiatan Pendukung.
     *
     * @return array<string, mixed>
     */
    public function currentReportQueryParams(): array
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];

        return array_filter([
            'period_id' => $filters['ref_academic_period_id']['value'] ?? null,
            'unit' => $filters['unit']['value'] ?? null,
            'activity_type_code' => $filters['activity_type_code']['value'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }
}
