<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionGroups;

use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionGroups\Pages\ManageTransactionGroups;
use App\Filament\Finance\Clusters\TransactionReferenceCluster;
use App\Models\Finance\FinTransactionGroup;
use App\Models\Finance\FinTransactionType;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Modal-driven CRUD resource for finance transaction groups (Kelompok).
 */
class TransactionGroupResource extends Resource
{
    protected static ?string $cluster = TransactionReferenceCluster::class;

    protected static ?string $model = FinTransactionGroup::class;

    protected static ?string $slug = 'ms-kelompok';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('finance.transaction_references.transaction_groups.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.transaction_references.transaction_groups.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.transaction_references.transaction_groups.plural_label');
    }

    /**
     * Eager load transactionType to avoid N+1 queries during table rendering.
     *
     * @return Builder<FinTransactionGroup>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('transactionType');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('fin_transaction_type_id')
                ->label(__('finance.transaction_references.transaction_groups.fields.transaction_type'))
                ->options(static fn (): array => FinTransactionType::selectOptions())
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('finance.transaction_references.transaction_groups.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(
                    table: FinTransactionGroup::class,
                    column: 'code',
                    ignoreRecord: true,
                    modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule->where(
                        'fin_transaction_type_id',
                        $get('fin_transaction_type_id'),
                    ),
                ),
            TextInput::make('name')
                ->label(__('finance.transaction_references.transaction_groups.fields.name'))
                ->required()
                ->maxLength(120),
            Select::make('user_type')
                ->label(__('finance.transaction_references.transaction_groups.fields.user_type'))
                ->options(static fn (): array => FinTransactionGroup::userTypeOptions())
                ->default(FinTransactionGroup::USER_TYPE_STUDENT)
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.transaction_references.transaction_groups.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.transaction_references.transaction_groups.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user_type')
                    ->label(__('finance.transaction_references.transaction_groups.fields.user_type'))
                    ->formatStateUsing(static fn (?string $state): string => FinTransactionGroup::userTypeOptions()[$state ?? ''] ?? (string) $state)
                    ->badge()
                    ->color(static fn (?string $state): string => $state === FinTransactionGroup::USER_TYPE_APPLICANT ? 'warning' : 'info')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('fin_transaction_type_id')
                    ->label(__('finance.transaction_references.transaction_groups.filters.transaction_type'))
                    ->options(static fn (): array => FinTransactionType::selectOptions())
                    ->placeholder(__('finance.transaction_references.transaction_groups.filters.all_types'))
                    ->searchable(),
            ], layout: FiltersLayout::AboveContent)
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
                DeleteBulkAction::make()
                    ->label(__('finance.transaction_references.actions.delete')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransactionGroups::route('/'),
        ];
    }
}
