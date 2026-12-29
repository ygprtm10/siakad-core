<?php

namespace App\Filament\Academic\Resources\SkpiProgramSettings\Pages;

use App\Filament\Academic\Resources\SkpiProgramSettings\SkpiProgramSettingResource;
use App\Models\StudentAffairs\SkpiProgramSetting;
use App\Services\Academic\SkpiService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail page for Setting Informasi Prodi (list-settingskpiprodi/{record}).
 */
class ViewSkpiProgramSetting extends ViewRecord
{
    protected static string $resource = SkpiProgramSettingResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('skpi.program_settings.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('skpi.program_settings.detail_subheading');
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
                ->label(__('skpi.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => SkpiProgramSettingResource::getUrl('index', panel: 'academic')),

            Action::make('createNew')
                ->label(__('skpi.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => SkpiProgramSettingResource::canCreate())
                ->url(static fn (): string => SkpiProgramSettingResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('skpi.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof SkpiProgramSetting
                    && SkpiProgramSettingResource::canEdit($this->record))
                ->url(fn (): string => SkpiProgramSettingResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('skpi.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof SkpiProgramSetting
                    && SkpiProgramSettingResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('skpi.program_settings.modals.delete.heading'))
                ->modalDescription(__('skpi.program_settings.modals.delete.description'))
                ->modalCancelActionLabel(__('skpi.actions.cancel'))
                ->action(function (): void {
                    /** @var SkpiProgramSetting $setting */
                    $setting = $this->getRecord();
                    abort_unless(SkpiProgramSettingResource::canDelete($setting), 403);

                    app(SkpiService::class)->deleteProgramSetting($setting);

                    Notification::make()
                        ->success()
                        ->title(__('skpi.program_settings.notifications.deleted'))
                        ->send();

                    $this->redirect(SkpiProgramSettingResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
