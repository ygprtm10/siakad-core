<?php

namespace App\Filament\Academic\Resources\GraduationParticipants\Pages;

use App\Filament\Academic\Resources\GraduationParticipants\GraduationParticipantResource;
use App\Models\Academic\GraduationParticipant;
use App\Services\Academic\GraduationManagementService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Create page for SIM Akademik Perkuliahan > Data Wisuda > Peserta Wisuda (list-pesertawisuda/tambah).
 */
class CreateGraduationParticipant extends CreateRecord
{
    protected static string $resource = GraduationParticipantResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string|Htmlable
    {
        return __('graduation_participant.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_participant.detail_subheading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('graduation_participant.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => GraduationParticipantResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(GraduationManagementService::class)->saveParticipant(
            data: $data,
            participant: null,
            actingUserId: Auth::id() !== null ? (int) Auth::id() : null,
        );
    }

    protected function getRedirectUrl(): string
    {
        /** @var GraduationParticipant $record */
        $record = $this->getRecord();

        return GraduationParticipantResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('graduation_participant.notifications.created'));
    }
}
