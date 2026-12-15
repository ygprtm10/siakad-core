<?php

namespace App\Filament\Pages\Settings;

use App\Enums\UserRole;
use App\Models\User;
use App\Settings\CampusSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Filament SettingsPage for managing campus profile, letterhead, and signatory metadata.
 */
class ManageCampusSettings extends SettingsPage
{
    protected static string $settings = CampusSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.settings.campus.navigation_label');
    }

    public function getTitle(): string
    {
        return __('gate.settings.campus.title');
    }

    public function getSavedNotificationTitle(): ?string
    {
        return __('gate.settings.saved_notification');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->hasRole(UserRole::SuperAdmin->value) || $user->can('View:ManageCampusSettings'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('gate.settings.campus.sections.identity'))
                ->columns(2)
                ->schema([
                    TextInput::make('institution_name')
                        ->label(__('gate.settings.campus.fields.institution_name'))
                        ->required()
                        ->maxLength(200),
                    TextInput::make('institution_code')
                        ->label(__('gate.settings.campus.fields.institution_code'))
                        ->required()
                        ->maxLength(30),
                    TextInput::make('foundation_name')
                        ->label(__('gate.settings.campus.fields.foundation_name'))
                        ->maxLength(200),
                    Select::make('default_locale')
                        ->label(__('gate.settings.campus.fields.default_locale'))
                        ->options([
                            'id' => __('gate.locales.id'),
                            'en' => __('gate.locales.en'),
                        ])
                        ->required(),
                ]),
            Section::make(__('gate.settings.campus.sections.contact'))
                ->columns(2)
                ->schema([
                    Textarea::make('address')
                        ->label(__('gate.settings.campus.fields.address'))
                        ->rows(3)
                        ->columnSpanFull(),
                    TextInput::make('phone')
                        ->label(__('gate.settings.campus.fields.phone'))
                        ->maxLength(50),
                    TextInput::make('email')
                        ->label(__('gate.settings.campus.fields.email'))
                        ->email()
                        ->maxLength(150),
                    TextInput::make('website')
                        ->label(__('gate.settings.campus.fields.website'))
                        ->url()
                        ->maxLength(200),
                    TextInput::make('logo_path')
                        ->label(__('gate.settings.campus.fields.logo_path'))
                        ->maxLength(255),
                ]),
            Section::make(__('gate.settings.campus.sections.letterhead'))
                ->columns(2)
                ->schema([
                    TextInput::make('letterhead_title')
                        ->label(__('gate.settings.campus.fields.letterhead_title'))
                        ->maxLength(200),
                    TextInput::make('letterhead_subtitle')
                        ->label(__('gate.settings.campus.fields.letterhead_subtitle'))
                        ->maxLength(255),
                    TextInput::make('signatory_name')
                        ->label(__('gate.settings.campus.fields.signatory_name'))
                        ->maxLength(150),
                    TextInput::make('signatory_title')
                        ->label(__('gate.settings.campus.fields.signatory_title'))
                        ->maxLength(120),
                    TextInput::make('signatory_id_number')
                        ->label(__('gate.settings.campus.fields.signatory_id_number'))
                        ->maxLength(50),
                ]),
            Section::make(__('gate.settings.campus.sections.pmb_storefront'))
                ->columns(2)
                ->schema([
                    TextInput::make('pmb_hero_headline')
                        ->label(__('gate.settings.campus.fields.pmb_hero_headline'))
                        ->maxLength(200)
                        ->columnSpanFull(),
                    Textarea::make('pmb_hero_subheadline')
                        ->label(__('gate.settings.campus.fields.pmb_hero_subheadline'))
                        ->rows(3)
                        ->columnSpanFull(),
                    TextInput::make('pmb_brochure_url')
                        ->label(__('gate.settings.campus.fields.pmb_brochure_url'))
                        ->url()
                        ->maxLength(255),
                    TextInput::make('pmb_whatsapp_number')
                        ->label(__('gate.settings.campus.fields.pmb_whatsapp_number'))
                        ->helperText(__('gate.settings.campus.fields.pmb_whatsapp_number_helper'))
                        ->maxLength(30),
                ]),
        ]);
    }
}
