<?php

namespace App\Filament\Academic\Resources\GraduationParticipants\Pages;

use App\Filament\Academic\Resources\GraduationParticipants\GraduationParticipantResource;
use App\Models\Academic\GraduationParticipant;
use App\Services\Academic\GraduationManagementService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Edit page for SIM Akademik Perkuliahan > Data Wisuda > Peserta Wisuda (list-pesertawisuda/{record}/edit).
 * Strictly enforces validation lock (abort 403 & service guard when is_validated === true).
 */
class EditGraduationParticipant extends EditRecord
{
    protected static string $resource = GraduationParticipantResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('graduation_participant.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_participant.detail_subheading');
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var GraduationParticipant $participant */
        $participant = $this->getRecord();
        abort_if($participant->is_validated, 403);
    }

    /**
     * Hydrate read-only student summary display fields before form fill.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $summary = app(GraduationManagementService::class)->resolveYudisiumApplicationSummary(
            is_numeric($data['yudisium_application_id'] ?? null)
                ? (int) $data['yudisium_application_id']
                : null,
        );

        $data['cohort_display'] = $summary['cohort'];
        $data['study_program_display'] = $summary['study_program'];
        $data['yudisium_period_display'] = $summary['yudisium_period'];
        $data['ipk_display'] = $summary['ipk'];

        return $data;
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

            Action::make('cancel')
                ->label(__('graduation_participant.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => GraduationParticipantResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var GraduationParticipant $participant */
        $participant = $record;
        abort_if($participant->is_validated, 403);

        return app(GraduationManagementService::class)->saveParticipant(
            data: $data,
            participant: $participant,
            actingUserId: Auth::id() !== null ? (int) Auth::id() : null,
        );
    }

    protected function getRedirectUrl(): string
    {
        /** @var GraduationParticipant $record */
        $record = $this->getRecord();

        return GraduationParticipantResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('graduation_participant.notifications.updated'));
    }
}
