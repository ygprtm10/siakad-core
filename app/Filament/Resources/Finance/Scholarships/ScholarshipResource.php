<?php

namespace App\Filament\Resources\Finance\Scholarships;

use App\Enums\DiscountType;
use App\Enums\FeederFinancingCode;
use App\Filament\Resources\Finance\Scholarships\Pages\CreateScholarship;
use App\Filament\Resources\Finance\Scholarships\Pages\EditScholarship;
use App\Filament\Resources\Finance\Scholarships\Pages\ListScholarships;
use App\Models\Finance\Scholarship;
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
 * Filament resource for managing scholarship and KIP-K discount schemes mapped to Neo Feeder financing codes.
 */
class ScholarshipResource extends Resource
{
    protected static ?string $model = Scholarship::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.scholarships.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.scholarships.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.scholarships.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('finance.scholarships.sections.general'))
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label(__('finance.scholarships.fields.code'))
                        ->required()
                        ->maxLength(30)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label(__('finance.scholarships.fields.name'))
                        ->required()
                        ->maxLength(120),
                    Select::make('discount_type')
                        ->label(__('finance.scholarships.fields.discount_type'))
                        ->options(DiscountType::class)
                        ->default(DiscountType::Percentage)
                        ->required(),
                    TextInput::make('discount_value')
                        ->label(__('finance.scholarships.fields.discount_value'))
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    Select::make('feeder_financing_code')
                        ->label(__('finance.scholarships.fields.feeder_financing_code'))
                        ->helperText(__('finance.scholarships.fields.feeder_financing_code_helper'))
                        ->options(static fn (): array => FeederFinancingCode::options())
                        ->default(FeederFinancingCode::PartialScholarship->value)
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('finance.scholarships.fields.is_active'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.scholarships.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.scholarships.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('discount_type')
                    ->label(__('finance.scholarships.fields.discount_type'))
                    ->badge(),
                TextColumn::make('discount_value')
                    ->label(__('finance.scholarships.fields.discount_value'))
                    ->formatStateUsing(static fn (Scholarship $record): string => $record->discount_type === DiscountType::Percentage
                        ? number_format((float) $record->discount_value, 2).'%'
                        : 'Rp '.number_format((float) $record->discount_value, 2, ',', '.')),
                TextColumn::make('feeder_financing_code')
                    ->label(__('finance.scholarships.fields.feeder_financing_code'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => FeederFinancingCode::tryFrom((string) $state)?->getLabel() ?? (string) $state)
                    ->color(static fn (?string $state): string|array|null => FeederFinancingCode::tryFrom((string) $state)?->getColor() ?? 'gray'),
                IconColumn::make('is_active')
                    ->label(__('finance.scholarships.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('feeder_financing_code')
                    ->label(__('finance.scholarships.fields.feeder_financing_code'))
                    ->options(static fn (): array => FeederFinancingCode::options()),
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
            'index' => ListScholarships::route('/'),
            'create' => CreateScholarship::route('/create'),
            'edit' => EditScholarship::route('/{record}/edit'),
        ];
    }
}
