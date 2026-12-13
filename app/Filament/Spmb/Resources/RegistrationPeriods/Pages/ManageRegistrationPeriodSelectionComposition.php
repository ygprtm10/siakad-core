<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated sub-navigation page for managing Selection Weight Composition (Komposisi Seleksi).
 */
class ManageRegistrationPeriodSelectionComposition extends EditRecord
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.selection_composition');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.sub_navigation.selection_composition'), $this->getRecordTitle());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.registration_periods.sections.selection_composition'))
                ->columnSpanFull()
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
        ]);
    }
}
