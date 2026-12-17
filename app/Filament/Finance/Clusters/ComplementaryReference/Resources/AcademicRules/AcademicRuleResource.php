<?php

namespace App\Filament\Finance\Clusters\ComplementaryReference\Resources\AcademicRules;

use App\Filament\Finance\Clusters\ComplementaryReference\Resources\AcademicRules\Pages\ListAcademicRules;
use App\Filament\Finance\Clusters\ComplementaryReferenceCluster;
use App\Models\Finance\FinAcademicRule;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only list of system billing events and academic clearance rules.
 */
class AcademicRuleResource extends Resource
{
    protected static ?string $cluster = ComplementaryReferenceCluster::class;

    protected static ?string $model = FinAcademicRule::class;

    protected static ?string $slug = 'ms-aturan';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('finance.complementary_references.academic_rules.plural_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.complementary_references.academic_rules.label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.complementary_references.fields.code'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.complementary_references.fields.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_event')
                    ->label(__('finance.complementary_references.fields.is_event'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('is_academic_rule')
                    ->label(static::getModelLabel())
                    ->boolean()
                    ->alignCenter(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicRules::route('/'),
        ];
    }
}
