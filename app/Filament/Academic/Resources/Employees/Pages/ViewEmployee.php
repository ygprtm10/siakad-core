<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use App\Models\Academic\Employee;
use App\Services\Academic\EmployeeManagementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

/**
 * Data Pegawai - Detail Pegawai read-only view with top identity summary,
 * 4 horizontal tabs (Kontak, Kepegawaian, Pembimbing, Lain-lain), photo quick-update modal,
 * and Cetak Biodata action.
 */
class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    public static function getNavigationLabel(): string
    {
        return __('academic.employees.sub_navigation.detail');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.view');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.employees.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => EmployeeResource::getUrl('index')),

            Action::make('createNew')
                ->label(__('academic.employees.actions.create_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => EmployeeResource::canCreate())
                ->url(static fn (): string => EmployeeResource::getUrl('create')),

            EditAction::make()
                ->label(__('academic.employees.actions.edit'))
                ->color('warning'),

            Action::make('printBiodata')
                ->label(__('academic.employees.actions.print_biodata'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->url(fn (): string => route('academic.employees.biodata', ['employee' => $this->getRecord()->getKey()]))
                ->openUrlInNewTab(),

            Action::make('changePhoto')
                ->label(__('academic.employees.actions.change_photo'))
                ->icon(Heroicon::OutlinedCamera)
                ->color('gray')
                ->modalHeading(__('academic.employees.modals.change_photo_heading'))
                ->visible(fn (): bool => EmployeeResource::canEdit($this->getRecord()))
                ->schema([
                    FileUpload::make('photo_path')
                        ->label(__('academic.employees.fields.photo'))
                        ->helperText(__('academic.employees.fields.photo_helper'))
                        ->disk('public')
                        ->directory('employee-photos')
                        ->visibility('public')
                        ->acceptedFileTypes(['image/jpeg', 'image/png'])
                        ->image()
                        ->maxSize(2048)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Employee $record */
                    $record = $this->getRecord();
                    $oldPhotoPath = Employee::normalizePublicStoragePath($record->photo_path);
                    $newPhotoPath = Employee::normalizePublicStoragePath(
                        is_string($data['photo_path'] ?? null) ? $data['photo_path'] : null,
                    );

                    $record->update(['photo_path' => $newPhotoPath]);
                    $record->refresh();

                    if ($oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
                        Storage::disk('public')->delete($oldPhotoPath);
                    }

                    Notification::make()
                        ->success()
                        ->title(__('academic.employees.notifications.photo_updated'))
                        ->send();
                }),

            DeleteAction::make()
                ->label(__('academic.employees.actions.delete'))
                ->color('danger')
                ->before(function (DeleteAction $action): void {
                    /** @var Employee $record */
                    $record = $this->getRecord();
                    $check = app(EmployeeManagementService::class)->checkDeletable($record);

                    if (! $check['can_delete']) {
                        Notification::make()
                            ->danger()
                            ->title(__('academic.employees.notifications.delete_blocked_title'))
                            ->body((string) $check['reason'])
                            ->send();

                        $action->halt();
                    }
                }),
        ];
    }
}
