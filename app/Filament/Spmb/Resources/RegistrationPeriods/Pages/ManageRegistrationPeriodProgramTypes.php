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
 * Sub-navigation page for managing Program Types and Learning Systems (Jenis Program).
 */
class ManageRegistrationPeriodProgramTypes extends EditRecord
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.program_types');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.sub_navigation.program_types'), $this->getRecordTitle());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.registration_periods.sections.program_types'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('learning_system')
                        ->label(__('spmb.registration_periods.fields.learning_system'))
                        ->maxLength(120),
                    TextInput::make('education_level_label')
                        ->label(__('spmb.registration_periods.fields.education_level_label'))
                        ->required()
                        ->maxLength(100),
                    TextInput::make('registration_type_label')
                        ->label(__('spmb.registration_periods.fields.registration_type_label'))
                        ->required()
                        ->maxLength(60),
                    Toggle::make('has_concentration')
                        ->label(__('spmb.registration_periods.fields.has_concentration'))
                        ->default(false),
                    Repeater::make('program_types')
                        ->label(__('spmb.registration_periods.fields.program_types'))
                        ->columnSpanFull()
                        ->columns(4)
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('code')
                                ->label(__('spmb.registration_periods.fields.program_type_code'))
                                ->required()
                                ->maxLength(30),
                            TextInput::make('name')
                                ->label(__('spmb.registration_periods.fields.program_type_name'))
                                ->required()
                                ->maxLength(100),
                            TextInput::make('max_choices')
                                ->label(__('spmb.registration_periods.fields.program_type_max_choices'))
                                ->numeric()
                                ->default(2)
                                ->minValue(1)
                                ->maxValue(5)
                                ->required(),
                            Toggle::make('is_active')
                                ->label(__('spmb.registration_periods.fields.program_type_active'))
                                ->default(true),
                        ]),
                ]),
        ]);
    }
}
