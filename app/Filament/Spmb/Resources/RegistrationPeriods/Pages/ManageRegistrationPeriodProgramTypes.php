<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Reference\RefLearningSystem;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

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
                    Select::make('ref_learning_system_id')
                        ->label(__('spmb.registration_periods.fields.learning_system'))
                        ->relationship('refLearningSystem', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                        ->getOptionLabelFromRecordUsing(static fn (RefLearningSystem $record): string => sprintf('%s — %s', $record->code, $record->name))
                        ->searchable(['code', 'name'])
                        ->preload()
                        ->required(),
                    TextInput::make('education_level_label')
                        ->label(__('spmb.registration_periods.fields.education_level_label'))
                        ->required()
                        ->maxLength(100),
                    Select::make('ref_registration_type_id')
                        ->label(__('spmb.registration_periods.fields.registration_type_label'))
                        ->relationship('refRegistrationType', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('feeder_code'))
                        ->searchable()
                        ->preload()
                        ->required(),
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
