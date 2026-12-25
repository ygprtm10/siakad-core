<?php

namespace App\Filament\Resources\Finance\FeeSchedules;

use App\Filament\Resources\Finance\FeeSchedules\Pages\CreateFeeSchedule;
use App\Filament\Resources\Finance\FeeSchedules\Pages\EditFeeSchedule;
use App\Filament\Resources\Finance\FeeSchedules\Pages\ListFeeSchedules;
use App\Models\Finance\FeeSchedule;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing tuition and fee tariff schedules by study program, cohort, and period.
 */
class FeeScheduleResource extends Resource
{
    protected static ?string $model = FeeSchedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.fee_schedules.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.fee_schedules.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.fee_schedules.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('finance.fee_schedules.sections.tariff'))
                ->columns(2)
                ->schema([
                    Select::make('fee_type_id')
                        ->label(__('finance.fee_schedules.fields.fee_type'))
                        ->relationship('feeType', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('study_program_id')
                        ->label(__('finance.fee_schedules.fields.study_program'))
                        ->relationship('studyProgram', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('cohort_year')
                        ->label(__('finance.fee_schedules.fields.cohort_year'))
                        ->numeric()
                        ->minValue(2000)
                        ->maxValue(2100)
                        ->default((int) now()->format('Y'))
                        ->required(),
                    Select::make('academic_period_id')
                        ->label(__('finance.fee_schedules.fields.academic_period'))
                        ->helperText(__('finance.fee_schedules.fields.academic_period_helper'))
                        ->relationship('academicPeriod', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    TextInput::make('amount')
                        ->label(__('finance.fee_schedules.fields.amount'))
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(0)
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('finance.fee_schedules.fields.is_active'))
                        ->default(true),
                    TextInput::make('notes')
                        ->label(__('finance.fee_schedules.fields.notes'))
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('feeType.name')
                    ->label(__('finance.fee_schedules.fields.fee_type'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.name')
                    ->label(__('finance.fee_schedules.fields.study_program'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cohort_year')
                    ->label(__('finance.fee_schedules.fields.cohort_year'))
                    ->sortable(),
                TextColumn::make('academicPeriod.name')
                    ->label(__('finance.fee_schedules.fields.academic_period'))
                    ->placeholder(__('finance.fee_schedules.all_periods'))
                    ->sortable(),
                TextColumn::make('amount')
                    ->label(__('finance.fee_schedules.fields.amount'))
                    ->money('IDR')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('finance.fee_schedules.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('fee_type_id')
                    ->label(__('finance.fee_schedules.fields.fee_type'))
                    ->relationship('feeType', 'name')
                    ->preload(),
                SelectFilter::make('study_program_id')
                    ->label(__('finance.fee_schedules.fields.study_program'))
                    ->relationship('studyProgram', 'name')
                    ->preload(),
                SelectFilter::make('academic_period_id')
                    ->label(__('finance.fee_schedules.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeeSchedules::route('/'),
            'create' => CreateFeeSchedule::route('/create'),
            'edit' => EditFeeSchedule::route('/{record}/edit'),
        ];
    }
}
