<?php

namespace App\Filament\Academic\Resources\GraduationParticipants\Pages;

use App\Filament\Academic\Resources\GraduationParticipants\GraduationParticipantResource;
use App\Models\Academic\GraduationParticipant;
use App\Services\Academic\GraduationManagementService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Detail page for SIM Akademik Perkuliahan > Data Wisuda > Peserta Wisuda (list-pesertawisuda/{record}).
 * Enforces strict validation lock: hides Edit & Hapus when is_validated === true.
 */
class ViewGraduationParticipant extends ViewRecord
{
    protected static string $resource = GraduationParticipantResource::class;

    protected string $view = 'filament.academic.pages.graduation-participants.view-graduation-participant';

    /**
     * Logic-free detail payload for zero-@php Blade rendering.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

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
        $this->detailViewData = app(GraduationManagementService::class)
            ->buildParticipantDetailViewData($participant);
    }

    /**
     * Register all header actions unconditionally and gate Edit/Delete strictly on !is_validated.
     *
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

            Action::make('addNew')
                ->label(__('graduation_participant.actions.add'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => GraduationParticipantResource::canCreate())
                ->url(static fn (): string => GraduationParticipantResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('graduation_participant.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof GraduationParticipant
                    && GraduationParticipantResource::canEdit($this->record))
                ->url(fn (): string => GraduationParticipantResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('graduation_participant.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof GraduationParticipant
                    && GraduationParticipantResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('graduation_participant.modals.delete.heading'))
                ->modalDescription(__('graduation_participant.modals.delete.description'))
                ->modalCancelActionLabel(__('graduation_participant.actions.cancel'))
                ->action(function (): void {
                    /** @var GraduationParticipant $participant */
                    $participant = $this->getRecord();
                    abort_unless(GraduationParticipantResource::canDelete($participant), 403);

                    try {
                        app(GraduationManagementService::class)->deleteParticipant($participant);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message) ? $message : __('graduation_participant.validation.locked_after_validation'))
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('graduation_participant.notifications.deleted'))
                        ->send();

                    $this->redirect(GraduationParticipantResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
