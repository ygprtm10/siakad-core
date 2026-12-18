<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use App\Models\Academic\Employee;
use App\Services\Academic\EmployeeManagementService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

/**
 * Edit SIM Akademik Portal > Pegawai record alongside left record sub-navigation.
 */
class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    public static function getNavigationLabel(): string
    {
        return __('academic.employees.sub_navigation.detail');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.edit');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->color('info'),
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

    /**
     * Hydrate virtual homebase_key for hierarchical Home Base selector.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Employee $record */
        $record = $this->getRecord();
        $data['homebase_key'] = $record->homebase_key;

        return $data;
    }

    /**
     * Unpack virtual homebase_key into canonical homebase_type, homebase_id, and homebase_program_id.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = EmployeeResource::extractHomebaseFormData($data);

        /** @var Employee $record */
        $record = $this->getRecord();
        $oldPhotoPath = Employee::normalizePublicStoragePath($record->photo_path);
        $newPhotoPath = Employee::normalizePublicStoragePath(
            is_string($data['photo_path'] ?? null) ? $data['photo_path'] : null,
        );

        if ($oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        $oldSignaturePath = is_string($record->signature_path) ? trim($record->signature_path) : '';
        $newSignaturePath = is_string($data['signature_path'] ?? null) ? trim((string) $data['signature_path']) : '';

        if ($newSignaturePath === '') {
            $data['signature_original_filename'] = null;
        }

        if ($oldSignaturePath !== '' && $oldSignaturePath !== $newSignaturePath && Storage::disk('public')->exists($oldSignaturePath)) {
            Storage::disk('public')->delete($oldSignaturePath);
        }

        return $data;
    }
}
