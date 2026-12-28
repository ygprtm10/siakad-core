<?php

namespace App\Filament\Academic\Resources\StudentViolations\Pages;

use App\Filament\Academic\Resources\StudentViolations\StudentViolationResource;
use App\Models\StudentAffairs\StudentViolation;
use App\Services\Academic\StudentViolationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail page for Pelanggaran Mahasiswa (list-pelanggaranmhs/{record}).
 */
class ViewStudentViolation extends ViewRecord
{
    protected static string $resource = StudentViolationResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_violation.violations.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('student_violation.violations.detail_subheading');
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
                ->label(__('student_violation.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => StudentViolationResource::getUrl('index', panel: 'academic')),

            Action::make('createNew')
                ->label(__('student_violation.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => StudentViolationResource::canCreate())
                ->url(static fn (): string => StudentViolationResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('student_violation.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof StudentViolation
                    && StudentViolationResource::canEdit($this->record))
                ->url(fn (): string => StudentViolationResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('student_violation.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof StudentViolation
                    && StudentViolationResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('student_violation.violations.modals.delete.heading'))
                ->modalDescription(__('student_violation.violations.modals.delete.description'))
                ->modalCancelActionLabel(__('student_violation.actions.cancel'))
                ->action(function (): void {
                    /** @var StudentViolation $violation */
                    $violation = $this->getRecord();
                    abort_unless(StudentViolationResource::canDelete($violation), 403);

                    app(StudentViolationService::class)->deleteViolation($violation);

                    Notification::make()
                        ->success()
                        ->title(__('student_violation.violations.notifications.deleted'))
                        ->send();

                    $this->redirect(StudentViolationResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
