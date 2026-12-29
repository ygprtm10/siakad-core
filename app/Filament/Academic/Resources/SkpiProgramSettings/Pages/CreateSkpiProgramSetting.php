<?php

namespace App\Filament\Academic\Resources\SkpiProgramSettings\Pages;

use App\Filament\Academic\Resources\SkpiProgramSettings\SkpiProgramSettingResource;
use App\Models\StudentAffairs\SkpiProgramSetting;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for Setting Informasi Prodi (list-settingskpiprodi/tambah).
 */
class CreateSkpiProgramSetting extends CreateRecord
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
                ->visible(static fn (): bool => SkpiProgramSettingResource::canCreate())
                ->action('create'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        /** @var SkpiProgramSetting $record */
        $record = $this->getRecord();

        return SkpiProgramSettingResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('skpi.program_settings.notifications.created'));
    }
}
