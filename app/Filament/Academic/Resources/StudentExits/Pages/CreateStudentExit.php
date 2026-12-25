<?php

namespace App\Filament\Academic\Resources\StudentExits\Pages;

use App\Filament\Academic\Resources\StudentExits\StudentExitResource;
use App\Services\Academic\StudentExitService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Single student exit creation page (/academic/list-mhskeluar/tambah).
 */
class CreateStudentExit extends CreateRecord
{
    protected static string $resource = StudentExitResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.student_exit.titles.data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.administrasi.student_exit.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentExitResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.administrasi.student_exit.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('create'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Persist exit record transactionally via StudentExitService so student & latest AKM stay in sync.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(StudentExitService::class)->recordSingleExit(
            studentId: (int) ($data['student_id'] ?? 0),
            data: $data,
            userId: Auth::id(),
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('academic.administrasi.student_exit.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return StudentExitResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
