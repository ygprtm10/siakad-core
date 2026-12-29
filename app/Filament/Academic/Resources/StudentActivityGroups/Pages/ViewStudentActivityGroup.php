<?php

namespace App\Filament\Academic\Resources\StudentActivityGroups\Pages;

use App\Filament\Academic\Resources\StudentActivityGroups\StudentActivityGroupResource;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Detail page for Kelompok Aktivitas (list-kelompokaktivitasmhs/{record}).
 */
class ViewStudentActivityGroup extends ViewRecord
{
    protected static string $resource = StudentActivityGroupResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.groups.detail_heading');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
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

            Action::make('createNew')
                ->label(__('student_activity.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => StudentActivityGroupResource::canCreate())
                ->url(static fn (): string => StudentActivityGroupResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('student_activity.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof StudentActivityGroup
                    && StudentActivityGroupResource::canEdit($this->record))
                ->url(fn (): string => StudentActivityGroupResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('student_activity.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof StudentActivityGroup
                    && StudentActivityGroupResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('student_activity.groups.modals.delete.heading'))
                ->modalDescription(__('student_activity.groups.modals.delete.description'))
                ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                ->action(function (): void {
                    /** @var StudentActivityGroup $group */
                    $group = $this->getRecord();
                    abort_unless(StudentActivityGroupResource::canDelete($group), 403);

                    try {
                        app(StudentActivityService::class)->deleteGroup($group);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message) ? $message : __('student_activity.groups.validation.has_children'))
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('student_activity.groups.notifications.deleted'))
                        ->send();

                    $this->redirect(StudentActivityGroupResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
