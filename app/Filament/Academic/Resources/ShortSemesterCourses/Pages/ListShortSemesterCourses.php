<?php

namespace App\Filament\Academic\Resources\ShortSemesterCourses\Pages;

use App\Filament\Academic\Resources\ShortSemesterCourses\ShortSemesterCourseResource;
use App\Services\Academic\ShortSemesterCourseService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * List page for SIM Akademik Perkuliahan > Semester Pendek > Buka Mata Kuliah dan Kelas
 * (slug: list-mkpendek).
 *
 * Header actions are registered unconditionally:
 * 1. Green "+ Tambah Pendaftar Semester Pendek"
 * 2. Cyan "Import" ActionGroup ("Import" modal + "Log Import" modal)
 *
 * Bulk course lifecycle actions (Selenggarakan MK, Batalkan Penyelenggaraan, Buat Kelas)
 * are rendered inside Filament's table toolbarActions() when >= 1 row is checked.
 */
class ListShortSemesterCourses extends ListRecords
{
    protected static string $resource = ShortSemesterCourseResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.courses.list_title');
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('addRegistrants')
                ->label(__('short_semester.courses.actions.add_registrants'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => ShortSemesterCourseResource::canCreate())
                ->url(fn (): string => ShortSemesterCourseResource::getUrl(
                    'create',
                    array_filter([
                        'period_id' => $this->activePeriodFilterId(),
                    ], static fn (mixed $v): bool => $v !== null),
                    panel: 'academic',
                )),

            ActionGroup::make([
                Action::make('importExcel')
                    ->label(__('short_semester.courses.actions.import'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('success')
                    ->visible(static fn (): bool => ShortSemesterCourseResource::canManage())
                    ->modalHeading(__('short_semester.courses.modals.import.heading'))
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('short_semester.courses.actions.import'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action
                        ->color('success')
                        ->icon(Heroicon::OutlinedArrowUpTray))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->extraModalFooterActions([
                        Action::make('downloadTemplate')
                            ->label(__('short_semester.courses.actions.download_template'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('info')
                            ->url(static fn (): string => route('academic.short-semester.template-import'))
                            ->openUrlInNewTab(),
                    ])
                    ->schema([
                        FileUpload::make('file')
                            ->label(__('short_semester.courses.modals.import.file_label'))
                            ->disk('local')
                            ->directory('tmp-short-semester-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                '.xlsx',
                                '.xls',
                            ])
                            ->maxSize(5120)
                            ->helperText(__('short_semester.courses.modals.import.file_helper'))
                            ->required(),

                        Callout::make(__('short_semester.courses.modals.import.info_title'))
                            ->info()
                            ->icon(Heroicon::OutlinedInformationCircle)
                            ->description(__('short_semester.courses.modals.import.info_body')),
                    ])
                    ->action(function (array $data): void {
                        abort_unless(ShortSemesterCourseResource::canManage(), 403);

                        $relativePath = (string) ($data['file'] ?? '');

                        if ($relativePath === '') {
                            return;
                        }

                        $absolutePath = Storage::disk('local')->path($relativePath);

                        try {
                            $log = app(ShortSemesterCourseService::class)->importFromExcel(
                                $absolutePath,
                                Auth::id() !== null ? (int) Auth::id() : null,
                            );
                        } finally {
                            Storage::disk('local')->delete($relativePath);
                        }

                        $this->resetTable();

                        $notification = Notification::make()
                            ->color($log->success_count > 0 && $log->failed_count === 0
                                ? 'success'
                                : ($log->success_count > 0 ? 'warning' : 'danger'))
                            ->title(__('short_semester.courses.notifications.import_result', [
                                'success' => $log->success_count,
                                'failed' => $log->failed_count,
                            ]));

                        if (is_array($log->error_details) && $log->error_details !== []) {
                            $notification->body(implode(' | ', array_slice($log->error_details, 0, 5)));
                        }

                        $notification->send();
                    }),

                Action::make('importLogs')
                    ->label(__('short_semester.courses.actions.import_logs'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->color('info')
                    ->visible(static fn (): bool => ShortSemesterCourseResource::canViewAny())
                    ->modalHeading(__('short_semester.courses.modals.import_logs.heading'))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('short_semester.actions.close'))
                    ->modalContent(static fn (): View => view(
                        'filament.academic.components.short-semester-import-logs-modal',
                        [
                            'logs' => app(ShortSemesterCourseService::class)->buildImportLogsViewData(),
                        ],
                    )),
            ])
                ->label(__('short_semester.courses.actions.import'))
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Resolve currently selected short_semester_period_id table filter value if present.
     */
    public function activePeriodFilterId(): ?int
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];
        $val = $filters['short_semester_period_id']['value'] ?? null;

        return is_numeric($val) && (int) $val > 0 ? (int) $val : null;
    }
}
