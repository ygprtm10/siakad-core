<?php

namespace App\Filament\Finance\Pages;

use App\Enums\UserRole;
use App\Models\User;
use App\Settings\FinanceSettings;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Filament SettingsPage in SIM Keuangan (/finance) for managing institutional finance rules,
 * Midtrans pass-on fee toggles, manual transfer accounts, and academic blocking switches.
 */
class ManageFinanceSettings extends SettingsPage
{
    protected static string $settings = FinanceSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('finance.navigation.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.settings.finance.navigation_label');
    }

    public function getTitle(): string
    {
        return __('gate.settings.finance.title');
    }

    public function getSavedNotificationTitle(): ?string
    {
        return __('gate.settings.saved_notification');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value]) || $user->can('View:ManageFinanceSettings'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('gate.settings.finance.sections.midtrans_fee'))
                ->columns(2)
                ->schema([
                    Toggle::make('pass_on_fee')
                        ->label(__('gate.settings.finance.fields.pass_on_fee'))
                        ->helperText(__('gate.settings.finance.fields.pass_on_fee_helper'))
                        ->columnSpanFull(),
                    Select::make('admin_fee_type')
                        ->label(__('gate.settings.finance.fields.admin_fee_type'))
                        ->options([
                            'fixed' => __('gate.settings.finance.fee_types.fixed'),
                            'percentage' => __('gate.settings.finance.fee_types.percentage'),
                        ])
                        ->required(),
                    TextInput::make('admin_fee_value')
                        ->label(__('gate.settings.finance.fields.admin_fee_value'))
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                ]),
            Section::make(__('gate.settings.finance.sections.manual_transfer'))
                ->schema([
                    Toggle::make('enable_manual_transfer')
                        ->label(__('gate.settings.finance.fields.enable_manual_transfer')),
                    Repeater::make('manual_bank_accounts')
                        ->label(__('gate.settings.finance.fields.manual_bank_accounts'))
                        ->columns(3)
                        ->schema([
                            TextInput::make('bank_name')
                                ->label(__('gate.settings.finance.fields.bank_name'))
                                ->required()
                                ->maxLength(100),
                            TextInput::make('account_number')
                                ->label(__('gate.settings.finance.fields.account_number'))
                                ->required()
                                ->maxLength(60),
                            TextInput::make('account_holder')
                                ->label(__('gate.settings.finance.fields.account_holder'))
                                ->required()
                                ->maxLength(150),
                        ]),
                ]),
            Section::make(__('gate.settings.finance.sections.blocking_rules'))
                ->columns(3)
                ->schema([
                    Toggle::make('block_study_plan_on_unpaid_invoice')
                        ->label(__('gate.settings.finance.fields.block_study_plan_on_unpaid_invoice')),
                    Toggle::make('block_exam_on_unpaid_invoice')
                        ->label(__('gate.settings.finance.fields.block_exam_on_unpaid_invoice')),
                    Toggle::make('block_graduation_on_unpaid_invoice')
                        ->label(__('gate.settings.finance.fields.block_graduation_on_unpaid_invoice')),
                ]),
        ]);
    }
}
