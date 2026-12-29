<?php

namespace App\Filament\Academic\Resources\StudentViolations\Pages;

use App\Filament\Academic\Resources\StudentViolations\StudentViolationResource;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\User;
use App\Services\Academic\StudentViolationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Edit page for Pelanggaran Mahasiswa (list-pelanggaranmhs/{record}/edit).
 */
class EditStudentViolation extends EditRecord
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

            Action::make('save')
                ->label(__('student_violation.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof StudentViolation
                    && StudentViolationResource::canEdit($this->record))
                ->action('save'),

            Action::make('cancel')
                ->label(__('student_violation.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => StudentViolationResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var StudentViolation $violation */
        $violation = $record;
        $user = Auth::user();

        return app(StudentViolationService::class)->saveViolation(
            $data,
            $violation,
            $user instanceof User ? (int) $user->getKey() : null,
        );
    }

    protected function getRedirectUrl(): string
    {
        /** @var StudentViolation $record */
        $record = $this->getRecord();

        return StudentViolationResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('student_violation.violations.notifications.updated'));
    }
}
