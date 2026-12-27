<?php

namespace App\Filament\Academic\Resources\YudisiumParticipants\Pages;

use App\Filament\Academic\Pages\Reports\StudentDiplomaReportPage;
use App\Filament\Academic\Pages\Reports\StudentTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\YudisiumListReportPage;
use App\Filament\Academic\Resources\YudisiumParticipants\YudisiumParticipantResource;
use App\Services\Academic\YudisiumParticipantService;
use App\Services\Academic\YudisiumService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * List page for SIM Akademik Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta
 * (slug: list-yudisium).
 *
 * Registers ALL header actions unconditionally (+ Tambah, Aksi dropdown [Import PISN,
 * Import Yudisium, Download Foto Mahasiswa Lulus], Cetak dropdown [Daftar Yudisium,
 * Transkrip Mahasiswa, Ijazah Mahasiswa]) with explicit panel: 'academic' on all getUrl() calls.
 */
class ListYudisiumParticipants extends ListRecords
{
    protected static string $resource = YudisiumParticipantResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.participants.list_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.participants.list_subheading');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('yudisium.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => YudisiumParticipantResource::canCreate()),

            Action::make('checkPisnUploadStatus')
                ->label(__('yudisium.participants.actions.check_pisn_status'))
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('info')
                ->visible(static fn (): bool => YudisiumParticipantResource::canViewAny())
                ->modalHeading(__('yudisium.participants.pisn_status.modal_heading'))
                ->modalWidth('5xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('yudisium.actions.close'))
                ->modalContent(static fn (): View => view(
                    'filament.academic.components.yudisium-pisn-import-logs-modal',
                    [
                        'logs' => app(YudisiumParticipantService::class)->buildPisnImportLogsViewData(),
                    ],
                )),

            ActionGroup::make([
                Action::make('importPisn')
                    ->label(__('yudisium.participants.actions.import_pisn'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('primary')
                    ->visible(static fn (): bool => YudisiumParticipantResource::canManage())
                    ->modalHeading(__('yudisium.participants.modals.import_pisn.heading'))
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('yudisium.participants.actions.import_submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action
                        ->color('success')
                        ->icon(Heroicon::OutlinedArrowUpTray))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->extraModalFooterActions([
                        Action::make('downloadPisnTemplate')
                            ->label(__('yudisium.participants.actions.download_template'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('info')
                            ->url(fn (): string => route('academic.yudisium.template-pisn', $this->currentTemplateQueryParams()))
                            ->openUrlInNewTab(),
                    ])
                    ->schema([
                        FileUpload::make('file')
                            ->label(__('yudisium.participants.modals.import_pisn.file_label'))
                            ->disk('local')
                            ->directory('tmp-yudisium-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                '.xlsx',
                                '.xls',
                            ])
                            ->maxSize(5120)
                            ->helperText(__('yudisium.participants.modals.import_pisn.file_helper'))
                            ->required(),

                        Select::make('yudisium_period_id')
                            ->label(__('yudisium.participants.modals.import_pisn.yudisium_period'))
                            ->placeholder(__('yudisium.participants.filters.choose_all'))
                            ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                            ->default(fn (): ?int => $this->activeYudisiumPeriodFilter())
                            ->searchable()
                            ->native(false),

                        Select::make('unit_key')
                            ->label(__('yudisium.participants.modals.import_pisn.study_program'))
                            ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                            ->default(fn (): string => $this->activeUnitKeyFilter())
                            ->searchable()
                            ->native(false),

                        Callout::make(__('yudisium.participants.modals.import_pisn.info_title'))
                            ->info()
                            ->icon(Heroicon::OutlinedInformationCircle)
                            ->description(__('yudisium.participants.modals.import_pisn.info_body')),
                    ])
                    ->action(function (array $data): void {
                        abort_unless(YudisiumParticipantResource::canManage(), 403);

                        $relativePath = (string) ($data['file'] ?? '');
                        if ($relativePath === '') {
                            return;
                        }

                        $absolutePath = Storage::disk('local')->path($relativePath);
                        $periodId = is_numeric($data['yudisium_period_id'] ?? null)
                            ? (int) $data['yudisium_period_id']
                            : null;
                        $unitKey = is_string($data['unit_key'] ?? null) && trim($data['unit_key']) !== ''
                            ? trim((string) $data['unit_key'])
                            : null;

                        try {
                            $result = app(YudisiumParticipantService::class)->importPisnFromExcel(
                                $absolutePath,
                                $periodId,
                                $unitKey,
                            );
                        } finally {
                            Storage::disk('local')->delete($relativePath);
                        }

                        $this->resetTable();

                        Notification::make()
                            ->color($result['updated'] > 0 ? 'success' : 'warning')
                            ->title(__('yudisium.participants.notifications.import_pisn_result', [
                                'updated' => $result['updated'],
                                'skipped' => $result['skipped'],
                                'not_found' => $result['not_found'],
                            ]))
                            ->send();
                    }),

                Action::make('importYudisium')
                    ->label(__('yudisium.participants.actions.import_yudisium'))
                    ->icon(Heroicon::OutlinedDocumentArrowUp)
                    ->color('success')
                    ->visible(static fn (): bool => YudisiumParticipantResource::canManage())
                    ->modalHeading(__('yudisium.participants.modals.import_yudisium.heading'))
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('yudisium.participants.actions.import_submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action
                        ->color('success')
                        ->icon(Heroicon::OutlinedArrowUpTray))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->extraModalFooterActions([
                        Action::make('downloadYudisiumTemplate')
                            ->label(__('yudisium.participants.actions.download_template'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('info')
                            ->url(static fn (): string => route('academic.yudisium.template-yudisium'))
                            ->openUrlInNewTab(),
                    ])
                    ->schema([
                        FileUpload::make('file')
                            ->label(__('yudisium.participants.modals.import_yudisium.file_label'))
                            ->disk('local')
                            ->directory('tmp-yudisium-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                '.xlsx',
                                '.xls',
                            ])
                            ->maxSize(5120)
                            ->helperText(__('yudisium.participants.modals.import_yudisium.file_helper'))
                            ->required(),

                        Callout::make(__('yudisium.participants.modals.import_yudisium.info_title'))
                            ->info()
                            ->icon(Heroicon::OutlinedInformationCircle)
                            ->description(__('yudisium.participants.modals.import_yudisium.info_body')),
                    ])
                    ->action(function (array $data): void {
                        abort_unless(YudisiumParticipantResource::canManage(), 403);

                        $relativePath = (string) ($data['file'] ?? '');
                        if ($relativePath === '') {
                            return;
                        }

                        $absolutePath = Storage::disk('local')->path($relativePath);

                        try {
                            $result = app(YudisiumParticipantService::class)->importYudisiumFromExcel($absolutePath);
                        } finally {
                            Storage::disk('local')->delete($relativePath);
                        }

                        $this->resetTable();

                        $notification = Notification::make()
                            ->color($result['imported'] > 0 && $result['skipped'] === 0 ? 'success' : ($result['imported'] > 0 ? 'warning' : 'danger'))
                            ->title(__('yudisium.participants.notifications.import_yudisium_result', [
                                'imported' => $result['imported'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($result['errors'] !== []) {
                            $notification->body(implode(' | ', array_slice($result['errors'], 0, 5)));
                        }

                        $notification->send();
                    }),

                Action::make('downloadGraduatePhotos')
                    ->label(__('yudisium.participants.actions.download_photos'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->color('info')
                    ->visible(static fn (): bool => YudisiumParticipantResource::canViewAny())
                    ->modalHeading(__('yudisium.participants.modals.download_photos.heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('yudisium.participants.actions.download_submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action
                        ->color('primary')
                        ->icon(Heroicon::OutlinedArrowDownTray))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->schema([
                        Select::make('yudisium_period_id')
                            ->label(__('yudisium.participants.modals.download_photos.yudisium_period'))
                            ->placeholder(__('yudisium.participants.filters.choose_all'))
                            ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                            ->default(fn (): ?int => $this->activeYudisiumPeriodFilter())
                            ->searchable()
                            ->native(false),

                        Select::make('unit_key')
                            ->label(__('yudisium.participants.modals.download_photos.unit_key'))
                            ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                            ->default(fn (): string => $this->activeUnitKeyFilter())
                            ->searchable()
                            ->native(false),
                    ])
                    ->action(function (array $data): ?BinaryFileResponse {
                        $periodId = is_numeric($data['yudisium_period_id'] ?? null)
                            ? (int) $data['yudisium_period_id']
                            : null;
                        $unitKey = is_string($data['unit_key'] ?? null) && trim($data['unit_key']) !== ''
                            ? trim((string) $data['unit_key'])
                            : null;

                        $zipPath = app(YudisiumParticipantService::class)->buildGraduatePhotosZip($periodId, $unitKey);

                        if ($zipPath === null || ! is_file($zipPath)) {
                            Notification::make()
                                ->warning()
                                ->title(__('yudisium.participants.notifications.no_photos'))
                                ->send();

                            return null;
                        }

                        return response()->download($zipPath, 'foto_mahasiswa_lulus.zip', [
                            'Content-Type' => 'application/zip',
                        ])->deleteFileAfterSend(true);
                    }),
            ])
                ->label(__('yudisium.participants.actions.action_group'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),

            ActionGroup::make([
                Action::make('printYudisiumList')
                    ->label(__('yudisium.participants.actions.print_yudisium_list'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => YudisiumListReportPage::getUrl($this->currentReportQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printStudentTranscript')
                    ->label(__('yudisium.participants.actions.print_transcript'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->url(fn (): string => StudentTranscriptReportPage::getUrl($this->currentReportQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printStudentDiploma')
                    ->label(__('yudisium.participants.actions.print_diploma'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->url(fn (): string => StudentDiplomaReportPage::getUrl($this->currentReportQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),
            ])
                ->label(__('yudisium.participants.actions.print_group'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Resolve currently selected yudisium_period_id table filter value if any.
     */
    public function activeYudisiumPeriodFilter(): ?int
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];
        $val = $filters['yudisium_period_id']['value'] ?? null;

        return is_numeric($val) && (int) $val > 0 ? (int) $val : null;
    }

    /**
     * Resolve currently selected unit_key table filter value (or default university unit key).
     */
    public function activeUnitKeyFilter(): string
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];
        $val = $filters['unit_key']['value'] ?? null;

        return is_string($val) && trim($val) !== ''
            ? trim($val)
            : app(YudisiumService::class)->resolveDefaultUnitKey();
    }

    /**
     * Collect query parameters for PISN template download based on active table filters.
     *
     * @return array<string, mixed>
     */
    public function currentTemplateQueryParams(): array
    {
        return array_filter([
            'yudisium_period_id' => $this->activeYudisiumPeriodFilter(),
            'unit_key' => $this->activeUnitKeyFilter(),
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }

    /**
     * Collect active filter query parameters forwarded to the 3 Cetak report pages.
     *
     * @return array<string, mixed>
     */
    public function currentReportQueryParams(): array
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];

        return array_filter([
            'yudisium_period_id' => $this->activeYudisiumPeriodFilter(),
            'unit' => $this->activeUnitKeyFilter(),
            'entry_year' => $filters['entry_year']['value'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }
}
