<?php

namespace App\Filament\Academic\Resources\StudentActivities\Pages;

use App\Filament\Academic\Resources\StudentActivities\StudentActivityResource;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Create page for Aktivitas dan Prestasi (list-aktivitasmhs/tambah).
 */
class CreateStudentActivity extends CreateRecord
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
                ->visible(static fn (): bool => StudentActivityResource::canCreate())
                ->action('create'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $supervisors = is_array($data['supervisors'] ?? null) ? $data['supervisors'] : [];
        unset($data['supervisors']);

        $user = Auth::user();

        return app(StudentActivityService::class)->saveActivity(
            $data,
            $supervisors,
            null,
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

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('student_activity.activities.notifications.created'));
    }
}
