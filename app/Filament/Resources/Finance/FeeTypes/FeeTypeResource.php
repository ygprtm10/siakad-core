<?php

namespace App\Filament\Resources\Finance\FeeTypes;

use App\Enums\FeeBlockingStage;
use App\Filament\Resources\Finance\FeeTypes\Pages\CreateFeeType;
use App\Filament\Resources\Finance\FeeTypes\Pages\EditFeeType;
use App\Filament\Resources\Finance\FeeTypes\Pages\ListFeeTypes;
use App\Models\Finance\FeeType;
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
 * Filament resource for managing master finance fee types and their academic blocking stages.
 */
class FeeTypeResource extends Resource
{
    protected static ?string $model = FeeType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.fee_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.fee_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.fee_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('finance.fee_types.sections.general'))
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label(__('finance.fee_types.fields.code'))
                        ->required()
                        ->maxLength(30)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label(__('finance.fee_types.fields.name'))
                        ->required()
                        ->maxLength(120),
                    Select::make('blocking_stage')
                        ->label(__('finance.fee_types.fields.blocking_stage'))
                        ->options(FeeBlockingStage::class)
                        ->default(FeeBlockingStage::StudyPlan)
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('finance.fee_types.fields.is_active'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.fee_types.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.fee_types.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('blocking_stage')
                    ->label(__('finance.fee_types.fields.blocking_stage'))
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(__('finance.fee_types.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('blocking_stage')
                    ->label(__('finance.fee_types.fields.blocking_stage'))
                    ->options(FeeBlockingStage::class),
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
            'index' => ListFeeTypes::route('/'),
            'create' => CreateFeeType::route('/create'),
            'edit' => EditFeeType::route('/{record}/edit'),
        ];
    }
}
