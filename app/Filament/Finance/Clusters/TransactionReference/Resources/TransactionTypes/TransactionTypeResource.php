<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionTypes;

use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionTypes\Pages\ManageTransactionTypes;
use App\Filament\Finance\Clusters\TransactionReferenceCluster;
use App\Models\Finance\FinTransactionType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only Filament 5 resource for finance transaction types (Jenis Transaksi).
 */
class TransactionTypeResource extends Resource
{
    protected static ?string $cluster = TransactionReferenceCluster::class;

    protected static ?string $model = FinTransactionType::class;

    protected static ?string $slug = 'ms-jenistransaksi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('finance.transaction_references.transaction_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.transaction_references.transaction_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.transaction_references.transaction_types.plural_label');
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
            ->defaultSort('id')
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.transaction_references.transaction_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.transaction_references.transaction_types.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('number_format')
                    ->label(__('finance.transaction_references.transaction_types.fields.number_format'))
                    ->searchable(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransactionTypes::route('/'),
        ];
    }
}
