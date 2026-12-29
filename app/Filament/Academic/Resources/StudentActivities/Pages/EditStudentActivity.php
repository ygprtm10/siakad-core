<?php

namespace App\Filament\Academic\Resources\StudentActivities\Pages;

use App\Filament\Academic\Resources\StudentActivities\StudentActivityResource;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivitySupervisor;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Edit page for Aktivitas dan Prestasi (list-aktivitasmhs/{record}/edit).
 */
class EditStudentActivity extends EditRecord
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
     * Hydrate repeater state for Penanggung Jawab supervisors and radio boolean value.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var StudentActivity $record */
        $record = $this->getRecord();
        $record->loadMissing('supervisors');

        $data['is_academic'] = $record->is_academic ? 1 : 0;
        $data['supervisors'] = $record->supervisors
            ->map(static fn (StudentActivitySupervisor $supervisor): array => [
                'employee_id' => (int) $supervisor->employee_id,
            ])
            ->values()
            ->all();

        return $data;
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
                ->url(static fn (): string => StudentActivityResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('student_activity.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof StudentActivity
                    && StudentActivityResource::canEdit($this->record))
                ->action('save'),

            Action::make('cancel')
                ->label(__('student_activity.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => StudentActivityResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var StudentActivity $activity */
        $activity = $record;
        $supervisors = is_array($data['supervisors'] ?? null) ? $data['supervisors'] : [];
        unset($data['supervisors']);

        $user = Auth::user();

        return app(StudentActivityService::class)->saveActivity(
            $data,
            $supervisors,
            $activity,
            $user instanceof User ? (int) $user->getKey() : null,
            $user instanceof User ? (string) $user->name : null,
        );
    }

    protected function getRedirectUrl(): string
    {
        /** @var StudentActivity $record */
        $record = $this->getRecord();

        return StudentActivityResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('student_activity.activities.notifications.updated'));
    }
}
