<?php

namespace App\Filament\Pages\Settings;

use App\Enums\UserRole;
use App\Models\User;
use App\Settings\IntegrationSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Filament SettingsPage for managing encrypted Midtrans keys and Neo Feeder PDDikti credentials.
 */
class ManageIntegrationSettings extends SettingsPage
{
    protected static string $settings = IntegrationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.settings.integration.navigation_label');
    }

    public function getTitle(): string
    {
        return __('gate.settings.integration.title');
    }

    public function getSavedNotificationTitle(): ?string
    {
        return __('gate.settings.saved_notification');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->hasRole(UserRole::SuperAdmin->value) || $user->can('View:ManageIntegrationSettings'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('gate.settings.integration.sections.midtrans'))
                ->columns(2)
                ->schema([
                    Select::make('midtrans_environment')
                        ->label(__('gate.settings.integration.fields.midtrans_environment'))
                        ->options([
                            'sandbox' => __('gate.settings.integration.environments.sandbox'),
                            'production' => __('gate.settings.integration.environments.production'),
                        ])
                        ->required(),
                    TextInput::make('midtrans_merchant_id')
                        ->label(__('gate.settings.integration.fields.midtrans_merchant_id'))
                        ->maxLength(100),
                    TextInput::make('midtrans_client_key')
                        ->label(__('gate.settings.integration.fields.midtrans_client_key'))
                        ->password()
                        ->revealable()
                        ->maxLength(255),
                    TextInput::make('midtrans_server_key')
                        ->label(__('gate.settings.integration.fields.midtrans_server_key'))
                        ->password()
                        ->revealable()
                        ->maxLength(255),
                ]),
            Section::make(__('gate.settings.integration.sections.feeder'))
                ->columns(2)
                ->schema([
                    Toggle::make('feeder_sandbox_mode')
                        ->label(__('gate.settings.integration.fields.feeder_sandbox_mode'))
                        ->helperText(__('gate.settings.integration.fields.feeder_sandbox_mode_helper'))
                        ->columnSpanFull(),
                    TextInput::make('feeder_base_url')
                        ->label(__('gate.settings.integration.fields.feeder_base_url'))
                        ->url()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('feeder_username')
                        ->label(__('gate.settings.integration.fields.feeder_username'))
                        ->maxLength(120),
                    TextInput::make('feeder_password')
                        ->label(__('gate.settings.integration.fields.feeder_password'))
                        ->password()
                        ->revealable()
                        ->maxLength(255),
                    Toggle::make('feeder_auto_sync_enabled')
                        ->label(__('gate.settings.integration.fields.feeder_auto_sync_enabled')),
                    TextInput::make('feeder_batch_chunk_size')
                        ->label(__('gate.settings.integration.fields.feeder_batch_chunk_size'))
                        ->integer()
                        ->minValue(1)
                        ->maxValue(500)
                        ->required(),
                ]),
        ]);
    }
}
