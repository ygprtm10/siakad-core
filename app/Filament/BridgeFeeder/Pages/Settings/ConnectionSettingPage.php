<?php

namespace App\Filament\BridgeFeeder\Pages\Settings;

use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Services\BridgeFeeder\BridgefeederSyncService;
use App\Services\Feeder\NeoFeederClient;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Pengaturan > Koneksi Neo Feeder configuration page with encrypted password storage,
 * Sandbox/Live mode selection, and cascade class deletion policy toggle.
 *
 * @property Schema $form
 */
class ConnectionSettingPage extends Page
{
    protected static ?string $slug = 'pengaturan/koneksi-neo-feeder';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.bridgefeeder.pages.connection-setting-page';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('bridgefeeder.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('bridgefeeder.navigation.items.connection_settings');
    }

    public function getTitle(): string|Htmlable
    {
        return __('bridgefeeder.settings.connection.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bridgefeeder.settings.connection.subheading');
    }

    public function mount(): void
    {
        $connection = BridgefeederConnection::resolveActive();

        $this->form->fill([
            'name' => $connection->name,
            'endpoint_url' => $connection->endpoint_url,
            'username' => $connection->username,
            'password' => null,
            'mode' => $connection->mode,
            'cascade_delete_class' => (bool) $connection->cascade_delete_class,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('bridgefeeder.settings.connection.section_heading'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('bridgefeeder.settings.connection.fields.name'))
                            ->required()
                            ->maxLength(100),
                        Select::make('mode')
                            ->label(__('bridgefeeder.settings.connection.fields.mode'))
                            ->options([
                                'sandbox' => __('bridgefeeder.settings.connection.modes.sandbox'),
                                'live' => __('bridgefeeder.settings.connection.modes.live'),
                            ])
                            ->required(),
                        TextInput::make('endpoint_url')
                            ->label(__('bridgefeeder.settings.connection.fields.endpoint_url'))
                            ->url()
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('username')
                            ->label(__('bridgefeeder.settings.connection.fields.username'))
                            ->required()
                            ->maxLength(120),
                        TextInput::make('password')
                            ->label(__('bridgefeeder.settings.connection.fields.password'))
                            ->helperText(__('bridgefeeder.settings.connection.fields.password_helper'))
                            ->password()
                            ->revealable()
                            ->maxLength(255),
                    ]),

                Section::make(__('bridgefeeder.settings.connection.policy_heading'))
                    ->schema([
                        Toggle::make('cascade_delete_class')
                            ->label(__('bridgefeeder.settings.connection.fields.cascade_delete_class'))
                            ->helperText(__('bridgefeeder.settings.connection.fields.cascade_delete_class_helper')),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testConnection')
                ->label(__('bridgefeeder.settings.connection.actions.test'))
                ->icon(Heroicon::OutlinedBolt)
                ->color('info')
                ->action(function (): void {
                    $result = app(BridgefeederSyncService::class)->testConnection();

                    Notification::make()
                        ->title($result['message'])
                        ->status($result['success'] ? 'success' : 'danger')
                        ->send();
                }),
        ];
    }

    /**
     * Validate and persist Neo Feeder connection settings with encrypted password handling.
     */
    public function save(): void
    {
        $state = $this->form->getState();
        $connection = BridgefeederConnection::resolveActive();

        app(NeoFeederClient::class)->forgetToken();

        $connection->forceFill([
            'name' => trim((string) ($state['name'] ?? 'Neo Feeder PDDikti')),
            'endpoint_url' => trim((string) ($state['endpoint_url'] ?? '')),
            'username' => trim((string) ($state['username'] ?? '')),
            'mode' => (string) ($state['mode'] ?? 'sandbox'),
            'cascade_delete_class' => (bool) ($state['cascade_delete_class'] ?? true),
            'is_active' => true,
        ]);

        if (filled($state['password'] ?? null)) {
            $connection->setPlainPassword((string) $state['password']);
        }

        $connection->save();

        app(NeoFeederClient::class)->forgetToken();

        // Clear plain-text password field after persisting encrypted value.
        $this->data['password'] = null;

        Notification::make()
            ->title(__('bridgefeeder.notifications.connection_saved'))
            ->success()
            ->send();
    }
}
