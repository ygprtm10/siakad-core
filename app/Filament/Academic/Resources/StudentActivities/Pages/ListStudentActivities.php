<?php

namespace App\Filament\Academic\Resources\StudentActivities\Pages;

use App\Filament\Academic\Resources\StudentActivities\StudentActivityResource;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * List page for SIM Akademik Kemahasiswaan > Aktivitas > Aktivitas dan Prestasi
 * (slug: list-aktivitasmhs).
 *
 * Registers ALL header actions unconditionally:
 * 1. Green + Tambah -> CreateStudentActivity
 * 2. Cyan Import -> Modal Import Aktivitas dan Prestasi (7-sheet .xlsx download + import)
 */
class ListStudentActivities extends ListRecords
{
    protected static string $resource = StudentActivityResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.activities.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('student_activity.activities.list_subheading');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('student_activity.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => StudentActivityResource::canCreate()),

            Action::make('importActivities')
                ->label(__('student_activity.actions.import'))
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->color('info')
                ->visible(static fn (): bool => StudentActivityResource::canManage())
                ->modalHeading(__('student_activity.activities.import_modal.heading'))
                ->modalWidth('xl')
                ->modalSubmitActionLabel(__('student_activity.activities.import_modal.submit'))
                ->modalSubmitAction(static fn (Action $action): Action => $action
                    ->color('success')
                    ->icon(Heroicon::OutlinedCloudArrowUp))
                ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                ->extraModalFooterActions([
                    Action::make('downloadImportTemplate')
                        ->label(__('student_activity.actions.download_template'))
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('gray')
                        ->url(static fn (): string => route('academic.student-activities.template-import'))
                        ->openUrlInNewTab(),
                ])
                ->schema([
                    FileUpload::make('file')
                        ->label(__('student_activity.activities.import_modal.file_label'))
                        ->disk('local')
                        ->directory('tmp-student-activity-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            '.xlsx',
                            '.xls',
                        ])
                        ->maxSize(5120)
                        ->helperText(__('student_activity.activities.import_modal.file_helper'))
                        ->required(),

                    Callout::make(__('student_activity.activities.import_modal.info_title'))
                        ->info()
                        ->icon(Heroicon::OutlinedInformationCircle)
                        ->description(static fn (): HtmlString => new HtmlString(
                            e(__('student_activity.activities.import_modal.info_prefix'))
                            .' <a href="'.e(route('academic.student-activities.template-import')).'" target="_blank" rel="noopener noreferrer" style="font-weight: 700; text-decoration: underline;">'
                            .e(__('student_activity.actions.download_template'))
                            .'</a> '
                            .e(__('student_activity.activities.import_modal.info_suffix')),
                        )),
                ])
                ->action(function (array $data): void {
                    abort_unless(StudentActivityResource::canManage(), 403);

                    $relativePath = (string) ($data['file'] ?? '');
                    if ($relativePath === '') {
                        return;
                    }

                    $absolutePath = Storage::disk('local')->path($relativePath);
                    $user = Auth::user();

                    try {
                        $result = app(StudentActivityService::class)->importFromExcel(
                            $absolutePath,
                            $user instanceof User ? (int) $user->getKey() : null,
                            $user instanceof User ? (string) $user->name : null,
                        );
                    } finally {
                        Storage::disk('local')->delete($relativePath);
                    }

                    $this->resetTable();

                    $notification = Notification::make()
                        ->color($result['imported'] > 0 ? ($result['skipped'] > 0 ? 'warning' : 'success') : 'warning')
                        ->title(__('student_activity.activities.notifications.import_result', [
                            'imported' => $result['imported'],
                            'skipped' => $result['skipped'],
                        ]));

                    if ($result['errors'] !== []) {
                        $notification->body(implode("\n", array_slice($result['errors'], 0, 5)));
                    }

                    $notification->send();
                }),
        ];
    }
}
