<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationPeriodService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for Detail Wisuda (list-wisuda/{record}/edit).
 */
class EditGraduationPeriod extends EditRecord
{
    protected static string $resource = GraduationPeriodResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.edit_title');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('graduation_period.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => GraduationPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('delete')
                ->label(__('graduation_period.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof GraduationPeriod && GraduationPeriodResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('graduation_period.modals.delete_heading'))
                ->modalDescription(__('graduation_period.modals.delete_description'))
                ->modalCancelActionLabel(__('graduation_period.actions.cancel'))
                ->action(function (): void {
                    if (! $this->record instanceof GraduationPeriod) {
                        return;
                    }

                    app(GraduationPeriodService::class)->deletePeriod($this->record);

                    Notification::make()
                        ->success()
                        ->title(__('graduation_period.notifications.deleted'))
                        ->send();

                    $this->redirect(GraduationPeriodResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return GraduationPeriodResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('graduation_period.notifications.updated');
    }
}
