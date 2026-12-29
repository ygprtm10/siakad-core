<?php

namespace App\Filament\Academic\Resources\SkpiProgramSettings\Pages;

use App\Filament\Academic\Resources\SkpiProgramSettings\SkpiProgramSettingResource;
use App\Models\StudentAffairs\SkpiProgramSetting;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for Setting Informasi Prodi (list-settingskpiprodi/{record}/edit).
 */
class EditSkpiProgramSetting extends EditRecord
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

            Action::make('save')
                ->label(__('skpi.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof SkpiProgramSetting
                    && SkpiProgramSettingResource::canEdit($this->record))
                ->action('save'),

            Action::make('cancel')
                ->label(__('skpi.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedXMark)
                ->url(fn (): string => SkpiProgramSettingResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        /** @var SkpiProgramSetting $record */
        $record = $this->getRecord();

        return SkpiProgramSettingResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('skpi.program_settings.notifications.updated'));
    }
}
