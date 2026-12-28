<?php

namespace App\Filament\Academic\Resources\StudentActivities\Pages;

use App\Filament\Academic\Resources\StudentActivities\StudentActivityResource;
use App\Models\StudentAffairs\StudentActivity;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail page for Aktivitas dan Prestasi (list-aktivitasmhs/{record}).
 */
class ViewStudentActivity extends ViewRecord
{
    protected static string $resource = StudentActivityResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.activities.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('student_activity.activities.detail_subheading');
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
                ->url(static fn (): string => StudentActivityResource::getUrl('index', panel: 'academic')),

            Action::make('createNew')
                ->label(__('student_activity.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => StudentActivityResource::canCreate())
                ->url(static fn (): string => StudentActivityResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('student_activity.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof StudentActivity
                    && StudentActivityResource::canEdit($this->record))
                ->url(fn (): string => StudentActivityResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('student_activity.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof StudentActivity
                    && StudentActivityResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('student_activity.activities.modals.delete.heading'))
                ->modalDescription(__('student_activity.activities.modals.delete.description'))
                ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                ->action(function (): void {
                    /** @var StudentActivity $activity */
                    $activity = $this->getRecord();
                    abort_unless(StudentActivityResource::canDelete($activity), 403);

                    app(StudentActivityService::class)->deleteActivity($activity);

                    Notification::make()
                        ->success()
                        ->title(__('student_activity.activities.notifications.deleted'))
                        ->send();

                    $this->redirect(StudentActivityResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
