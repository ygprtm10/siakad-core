<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\Frequencies;

use App\Filament\Finance\Clusters\TransactionReference\Resources\Frequencies\Pages\ManageFrequencies;
use App\Filament\Finance\Clusters\TransactionReferenceCluster;
use App\Models\Finance\FinFrequency;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only Filament 5 resource for finance billing frequencies (Frekuensi).
 */
class FrequencyResource extends Resource
{
    protected static ?string $cluster = TransactionReferenceCluster::class;

    protected static ?string $model = FinFrequency::class;

    protected static ?string $slug = 'ms-frekuensi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('finance.transaction_references.frequencies.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.transaction_references.frequencies.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.transaction_references.frequencies.plural_label');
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
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.transaction_references.frequencies.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.transaction_references.frequencies.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('days_count')
                    ->label(__('finance.transaction_references.frequencies.fields.days_count'))
                    ->alignEnd()
                    ->sortable(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFrequencies::route('/'),
        ];
    }
}
