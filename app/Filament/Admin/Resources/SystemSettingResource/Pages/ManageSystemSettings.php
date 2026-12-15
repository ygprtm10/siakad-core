<?php

namespace App\Filament\Admin\Resources\SystemSettingResource\Pages;

use App\Filament\Admin\Resources\SystemSettingResource;
use App\Models\Gate\SystemSetting;
use App\Services\Gate\SystemSettingService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Tabbed ManageRecords page for Application Settings (Daftar Pengaturan SIM — /admin/ms-setting)
 * with 7 native SEVIMA tabs and an SMTP test email modal on the Email tab.
 */
class ManageSystemSettings extends ManageRecords
{
    protected static string $resource = SystemSettingResource::class;

    /**
     * Define the 7 native Filament 5 tabs filtering system_settings by group.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            SystemSetting::GROUP_UNIVERSITY => Tab::make(__('gate.system_settings.tabs.university'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('group', SystemSetting::GROUP_UNIVERSITY)),
            SystemSetting::GROUP_SPMB => Tab::make(__('gate.system_settings.tabs.spmb'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('group', SystemSetting::GROUP_SPMB)),
            SystemSetting::GROUP_PAGE => Tab::make(__('gate.system_settings.tabs.page'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('group', SystemSetting::GROUP_PAGE)),
            SystemSetting::GROUP_EMAIL => Tab::make(__('gate.system_settings.tabs.email'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('group', SystemSetting::GROUP_EMAIL)),
            SystemSetting::GROUP_APPLICATION => Tab::make(__('gate.system_settings.tabs.application'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('group', SystemSetting::GROUP_APPLICATION)),
            SystemSetting::GROUP_PLUGIN => Tab::make(__('gate.system_settings.tabs.plugin'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('group', SystemSetting::GROUP_PLUGIN)),
            SystemSetting::GROUP_LABEL => Tab::make(__('gate.system_settings.tabs.label'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('group', SystemSetting::GROUP_LABEL)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestEmail')
                ->label(__('gate.system_settings.actions.send_test_email'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('info')
                ->visible(fn (): bool => $this->activeTab === SystemSetting::GROUP_EMAIL)
                ->modalHeading(__('gate.system_settings.test_email.modal_heading'))
                ->modalSubmitActionLabel(__('gate.system_settings.actions.send_test_email'))
                ->schema([
                    TextInput::make('recipient_email')
                        ->label(__('gate.system_settings.test_email.fields.recipient_email'))
                        ->email()
                        ->required()
                        ->maxLength(180),
                    TextInput::make('subject')
                        ->label(__('gate.system_settings.test_email.fields.subject'))
                        ->default(__('gate.system_settings.test_email.default_subject'))
                        ->required()
                        ->maxLength(200),
                ])
                ->action(function (array $data): void {
                    $recipient = trim((string) ($data['recipient_email'] ?? ''));
                    $subject = trim((string) ($data['subject'] ?? __('gate.system_settings.test_email.default_subject')));

                    try {
                        app(SystemSettingService::class)->sendTestEmail($recipient, $subject);

                        Notification::make()
                            ->success()
                            ->title(__('gate.system_settings.test_email.notifications.sent_title'))
                            ->body(__('gate.system_settings.test_email.notifications.sent_body', ['email' => $recipient]))
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->danger()
                            ->title(__('gate.system_settings.test_email.notifications.failed_title'))
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),
        ];
    }
}
