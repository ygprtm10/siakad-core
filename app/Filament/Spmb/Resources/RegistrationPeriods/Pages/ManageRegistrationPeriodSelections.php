<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Sub-navigation page managing Selection Stages and Selection Weight Composition
 * (Seleksi Pendaftaran & Komposisi Seleksi) using native Filament 5 Tabs and Repeater.
 */
class ManageRegistrationPeriodSelections extends EditRecord
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.selections');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.sub_navigation.selections'), $this->getRecordTitle());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('selection_settings_tabs')
                ->columnSpanFull()
                ->tabs([
                    Tab::make(__('spmb.registration_periods.tabs.selection_stages'))
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->schema([
                            Section::make(__('spmb.registration_periods.sections.selection_general'))
                                ->columns(2)
                                ->schema([
                                    TextInput::make('selection_process_type')
                                        ->label(__('spmb.registration_periods.fields.selection_process_type'))
                                        ->required()
                                        ->maxLength(50),
                                    Toggle::make('uses_report_card_scoring')
                                        ->label(__('spmb.registration_periods.fields.uses_report_card_scoring'))
                                        ->default(false),
                                    Textarea::make('selection_schedule')
                                        ->label(__('spmb.registration_periods.fields.selection_schedule'))
                                        ->rows(4)
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make(__('spmb.registration_periods.tabs.selection_composition'))
                        ->icon(Heroicon::OutlinedQueueList)
                        ->schema([
                            Section::make(__('spmb.registration_periods.sections.selection_composition'))
                                ->schema([
                                    Repeater::make('selection_stages')
                                        ->label(__('spmb.registration_periods.fields.selection_stages'))
                                        ->columns(5)
                                        ->defaultItems(0)
                                        ->schema([
                                            TextInput::make('stage_name')
                                                ->label(__('spmb.registration_periods.fields.stage_name'))
                                                ->required()
                                                ->maxLength(120),
                                            TextInput::make('selection_type')
                                                ->label(__('spmb.registration_periods.fields.selection_type'))
                                                ->required()
                                                ->maxLength(80),
                                            TextInput::make('weight_percentage')
                                                ->label(__('spmb.registration_periods.fields.weight_percentage'))
                                                ->numeric()
                                                ->suffix('%')
                                                ->default(100)
                                                ->minValue(0)
                                                ->maxValue(100)
                                                ->required(),
                                            TextInput::make('sort_order')
                                                ->label(__('spmb.registration_periods.fields.stage_sort_order'))
                                                ->numeric()
                                                ->default(1)
                                                ->minValue(1)
                                                ->required(),
                                            Toggle::make('is_required')
                                                ->label(__('spmb.registration_periods.fields.stage_required'))
                                                ->default(true),
                                        ]),
                                ]),
                        ]),
                ]),
        ]);
    }
}
