<?php

namespace App\Filament\Resources\Academic\CreditRules;

use App\Filament\Resources\Academic\CreditRules\Pages\CreateCreditRule;
use App\Filament\Resources\Academic\CreditRules\Pages\EditCreditRule;
use App\Filament\Resources\Academic\CreditRules\Pages\ListCreditRules;
use App\Models\Academic\CreditRule;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource for configuring maximum SKS credit caps based on previous semester IPS.
 */
class CreditRuleResource extends Resource
{
    protected static ?string $model = CreditRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 8;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.credit_rules.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.credit_rules.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.credit_rules.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('min_gpa')
                ->label(__('academic.credit_rules.fields.min_gpa'))
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.01)
                ->required(),
            TextInput::make('max_gpa')
                ->label(__('academic.credit_rules.fields.max_gpa'))
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.01)
                ->required(),
            TextInput::make('max_credits')
                ->label(__('academic.credit_rules.fields.max_credits'))
                ->numeric()
                ->minValue(1)
                ->maxValue(24)
                ->required(),
            Toggle::make('is_active')
                ->label(__('academic.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('min_gpa', 'desc')
            ->columns([
                TextColumn::make('min_gpa')
                    ->label(__('academic.credit_rules.fields.min_gpa'))
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('max_gpa')
                    ->label(__('academic.credit_rules.fields.max_gpa'))
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('max_credits')
                    ->label(__('academic.credit_rules.fields.max_credits'))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('academic.fields.is_active'))
                    ->boolean(),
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
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCreditRules::route('/'),
            'create' => CreateCreditRule::route('/create'),
            'edit' => EditCreditRule::route('/{record}/edit'),
        ];
    }
}
