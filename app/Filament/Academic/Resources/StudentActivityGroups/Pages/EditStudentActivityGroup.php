<?php

namespace App\Filament\Academic\Resources\StudentActivityGroups\Pages;

use App\Filament\Academic\Resources\StudentActivityGroups\StudentActivityGroupResource;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit page for Kelompok Aktivitas (list-kelompokaktivitasmhs/{record}/edit).
 */
class EditStudentActivityGroup extends EditRecord
{
    protected static string $resource = StudentActivityGroupResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.groups.detail_heading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('student_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => StudentActivityGroupResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('student_activity.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof StudentActivityGroup
                    && StudentActivityGroupResource::canEdit($this->record))
                ->action('save'),

            Action::make('cancel')
                ->label(__('student_activity.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => StudentActivityGroupResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var StudentActivityGroup $group */
        $group = $record;

        return app(StudentActivityService::class)->saveGroup($data, $group);
    }

    protected function getRedirectUrl(): string
    {
        /** @var StudentActivityGroup $record */
        $record = $this->getRecord();

        return StudentActivityGroupResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('student_activity.groups.notifications.updated'));
    }
}
