<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionAccounts;

use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionAccounts\Pages\ManageTransactionAccounts;
use App\Filament\Finance\Clusters\TransactionReferenceCluster;
use App\Models\Finance\FinTransactionAccount;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Modal-driven CRUD resource for finance transaction accounts
 * with bulk Neo Feeder fee type assignment.
 */
class TransactionAccountResource extends Resource
{
    protected static ?string $cluster = TransactionReferenceCluster::class;

    protected static ?string $model = FinTransactionAccount::class;

    protected static ?string $slug = 'ms-jenisakun';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('finance.transaction_references.transaction_accounts.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.transaction_references.transaction_accounts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.transaction_references.transaction_accounts.plural_label');
    }

    /**
     * Eager load group and frequency relations to prevent N+1 queries.
     *
     * @return Builder<FinTransactionAccount>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['group', 'frequency']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('finance.transaction_references.transaction_accounts.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(
                    table: FinTransactionAccount::class,
                    column: 'code',
                    ignoreRecord: true,
                ),
            TextInput::make('name')
                ->label(__('finance.transaction_references.transaction_accounts.fields.name'))
                ->required()
                ->maxLength(150),
            Select::make('fin_transaction_group_id')
                ->label(__('finance.transaction_references.transaction_accounts.fields.group'))
                ->relationship('group', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('neofeeder_fee_type')
                ->label(__('finance.transaction_references.transaction_accounts.fields.neofeeder_fee_type'))
                ->options(static fn (): array => FinTransactionAccount::neofeederFeeTypeOptions())
                ->nullable(),
            Select::make('fin_frequency_id')
                ->label(__('finance.transaction_references.transaction_accounts.fields.frequency'))
                ->relationship('frequency', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('auto_event')
                ->label(__('finance.transaction_references.transaction_accounts.fields.auto_event'))
                ->options(static fn (): array => FinTransactionAccount::autoEventOptions())
                ->nullable(),
            Checkbox::make('applies_to_student')
                ->label(__('finance.transaction_references.transaction_accounts.fields.applies_to_student'))
                ->default(true),
            Checkbox::make('applies_to_applicant')
                ->label(__('finance.transaction_references.transaction_accounts.fields.applies_to_applicant'))
                ->default(false),
            Checkbox::make('generate_lecture')
                ->label(__('finance.transaction_references.transaction_accounts.fields.generate_lecture'))
                ->default(true),
            Checkbox::make('use_edufin')
                ->label(__('finance.transaction_references.transaction_accounts.fields.use_edufin'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('group.name')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.group'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('neofeeder_fee_type')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.neofeeder_fee_type'))
                    ->formatStateUsing(static fn (?string $state): ?string => filled($state)
                        ? (FinTransactionAccount::neofeederFeeTypeOptions()[$state] ?? $state)
                        : null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('frequency.name')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.frequency'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('auto_event')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.auto_event'))
                    ->formatStateUsing(static fn (?string $state): ?string => filled($state)
                        ? (FinTransactionAccount::legacyEventLabels()[$state] ?? $state)
                        : null)
                    ->searchable()
                    ->sortable(),
                IconColumn::make('applies_to_student')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.applies_to_student'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('applies_to_applicant')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.applies_to_applicant'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('generate_lecture')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.generate_lecture'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('use_edufin')
                    ->label(__('finance.transaction_references.transaction_accounts.fields.use_edufin'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('fin_transaction_group_id')
                    ->label(__('finance.transaction_references.transaction_accounts.filters.group'))
                    ->relationship('group', 'name')
                    ->placeholder(__('finance.transaction_references.transaction_accounts.filters.all_groups'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('fin_frequency_id')
                    ->label(__('finance.transaction_references.transaction_accounts.filters.frequency'))
                    ->relationship('frequency', 'name')
                    ->placeholder(__('finance.transaction_references.transaction_accounts.filters.all_frequencies'))
                    ->searchable()
                    ->preload(),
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
                BulkAction::make('assignNeofeederFeeType')
                    ->label(__('finance.transaction_references.transaction_accounts.actions.assign_neofeeder_fee_type'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('info')
                    ->modalHeading(__('finance.transaction_references.transaction_accounts.actions.assign_neofeeder_fee_type_modal_heading'))
                    ->modalSubmitActionLabel(__('finance.transaction_references.transaction_accounts.actions.assign_neofeeder_fee_type_submit'))
                    ->schema([
                        Select::make('neofeeder_fee_type')
                            ->label(__('finance.transaction_references.transaction_accounts.fields.neofeeder_fee_type'))
                            ->options(static fn (): array => FinTransactionAccount::neofeederFeeTypeOptions())
                            ->required(),
                    ])
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records, array $data): void {
                        if ($records->isEmpty()) {
                            Notification::make()
                                ->title(__('finance.transaction_references.transaction_accounts.notifications.select_records_first'))
                                ->warning()
                                ->send();

                            return;
                        }

                        FinTransactionAccount::query()
                            ->whereIn('id', $records->modelKeys())
                            ->update([
                                'neofeeder_fee_type' => $data['neofeeder_fee_type'],
                            ]);

                        Notification::make()
                            ->title(__('finance.transaction_references.transaction_accounts.notifications.neofeeder_fee_type_updated', [
                                'count' => $records->count(),
                            ]))
                            ->success()
                            ->send();
                    }),
                DeleteBulkAction::make()
                    ->label(__('finance.transaction_references.actions.delete')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransactionAccounts::route('/'),
        ];
    }
}
