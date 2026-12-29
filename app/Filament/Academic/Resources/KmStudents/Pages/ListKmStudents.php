<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use App\Services\Academic\KampusBerdampakService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
 * List page for SIM Akademik Kampus Berdampak > Mahasiswa (list-mahasiswakm).
 *
 * Registers ALL header actions unconditionally:
 * 1. Green + Tambah -> CreateKmStudent
 * 2. Amber Aksi dropdown containing Import -> Modal Import Mahasiswa (6-sheet .xlsx download + import)
 */
class ListKmStudents extends ListRecords
{
    protected static string $resource = KmStudentResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.students.list_subheading');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('kampus_berdampak.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => KmStudentResource::canCreate()),

            ActionGroup::make([
                Action::make('importStudents')
                    ->label(__('kampus_berdampak.actions.import'))
                    ->icon(Heroicon::OutlinedCloudArrowUp)
                    ->color('info')
                    ->visible(static fn (): bool => KmStudentResource::canManage())
                    ->modalHeading(__('kampus_berdampak.students.import_modal.heading'))
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel(__('kampus_berdampak.students.import_modal.submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action
                        ->color('success')
                        ->icon(Heroicon::OutlinedCloudArrowUp))
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->extraModalFooterActions([
                        Action::make('downloadImportTemplate')
                            ->label(__('kampus_berdampak.actions.download_template'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('gray')
                            ->url(static fn (): string => route('academic.kampus-berdampak.students.template-import'))
                            ->openUrlInNewTab(),
                    ])
                    ->schema([
                        FileUpload::make('file')
                            ->label(__('kampus_berdampak.students.import_modal.file_label'))
                            ->disk('local')
                            ->directory('tmp-km-student-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                '.xlsx',
                                '.xls',
                            ])
                            ->maxSize(5120)
                            ->helperText(__('kampus_berdampak.students.import_modal.file_helper'))
                            ->required(),

                        Callout::make(__('kampus_berdampak.students.import_modal.info_title'))
                            ->info()
                            ->icon(Heroicon::OutlinedInformationCircle)
                            ->description(static fn (): HtmlString => new HtmlString(
                                e(__('kampus_berdampak.students.import_modal.info_prefix'))
                                .' <a href="'.e(route('academic.kampus-berdampak.students.template-import')).'" target="_blank" rel="noopener noreferrer" style="font-weight: 700; text-decoration: underline;">'
                                .e(__('kampus_berdampak.actions.download_template'))
                                .'</a> '
                                .e(__('kampus_berdampak.students.import_modal.info_suffix')),
                            )),
                    ])
                    ->action(function (array $data): void {
                        abort_unless(KmStudentResource::canManage(), 403);

                        $relativePath = (string) ($data['file'] ?? '');
                        if ($relativePath === '') {
                            return;
                        }

                        $absolutePath = Storage::disk('local')->path($relativePath);

                        try {
                            $result = app(KampusBerdampakService::class)->importStudentsFromExcel($absolutePath);
                        } finally {
                            Storage::disk('local')->delete($relativePath);
                        }

                        $this->resetTable();

                        $notification = Notification::make()
                            ->color($result['imported'] > 0 ? ($result['skipped'] > 0 ? 'warning' : 'success') : 'warning')
                            ->title(__('kampus_berdampak.students.notifications.import_result', [
                                'imported' => $result['imported'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($result['errors'] !== []) {
                            $notification->body(implode("\n", array_slice($result['errors'], 0, 5)));
                        }

                        $notification->send();
                    }),
            ])
                ->label(__('kampus_berdampak.actions.action_menu'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button()
                ->visible(static fn (): bool => KmStudentResource::canManage()),
        ];
    }
}
