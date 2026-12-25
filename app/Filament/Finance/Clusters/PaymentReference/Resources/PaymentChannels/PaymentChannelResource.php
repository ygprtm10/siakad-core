<?php

namespace App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels;

use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels\Pages\ManagePaymentChannels;
use App\Filament\Finance\Clusters\PaymentReferenceCluster;
use App\Models\Finance\FinPaymentChannel;
use App\Models\Finance\FinPaymentMethod;
use App\Services\Finance\PaymentChannelService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven CRUD resource for Payment Channels (Channel Pembayaran / ms-channel)
 * covering Midtrans SNAP channels and Internal offline/bank channels.
 */
class PaymentChannelResource extends Resource
{
    protected static ?string $cluster = PaymentReferenceCluster::class;

    protected static ?string $model = FinPaymentChannel::class;

    protected static ?string $slug = 'ms-channel';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('finance.payment_references.payment_channels.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.payment_references.payment_channels.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.payment_references.payment_channels.plural_label');
    }

    /**
     * Eager load parent payment method to prevent N+1 queries.
     *
     * @return Builder<FinPaymentChannel>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('paymentMethod');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('fin_payment_method_id')
                ->label(__('finance.payment_references.payment_channels.fields.payment_method'))
                ->options(static fn (): array => FinPaymentMethod::selectOptions())
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(static function (mixed $state, Set $set): void {
                    if (blank($state)) {
                        return;
                    }

                    $method = FinPaymentMethod::query()->find($state);

                    if ($method instanceof FinPaymentMethod) {
                        $set('provider', $method->provider);
                    }
                })
                ->required(),
            Select::make('provider')
                ->label(__('finance.payment_references.payment_channels.fields.provider'))
                ->options(static fn (): array => FinPaymentChannel::providerOptions())
                ->default(FinPaymentChannel::PROVIDER_MIDTRANS)
                ->live()
                ->required(),
            TextInput::make('code')
                ->label(__('finance.payment_references.payment_channels.fields.code'))
                ->required()
                ->maxLength(40)
                ->unique(
                    table: FinPaymentChannel::class,
                    column: 'code',
                    ignoreRecord: true,
                ),
            TextInput::make('name')
                ->label(__('finance.payment_references.payment_channels.fields.name'))
                ->required()
                ->maxLength(120),
            Select::make('channel_category')
                ->label(__('finance.payment_references.payment_channels.fields.channel_category'))
                ->options(static fn (): array => FinPaymentChannel::categoryOptions())
                ->default(FinPaymentChannel::CATEGORY_VA)
                ->required(),
            TextInput::make('sort_order')
                ->label(__('finance.payment_references.payment_channels.fields.sort_order'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->required(),
            FileUpload::make('logo_path')
                ->label(__('finance.payment_references.payment_channels.fields.logo'))
                ->disk('public')
                ->directory('finance/channels')
                ->visibility('public')
                ->image()
                ->maxSize(1024)
                ->nullable()
                ->columnSpanFull(),
            Select::make('admin_fee_type')
                ->label(__('finance.payment_references.payment_channels.fields.admin_fee_type'))
                ->options(static fn (): array => FinPaymentChannel::adminFeeTypeOptions())
                ->default(FinPaymentChannel::ADMIN_FEE_FIXED)
                ->required(),
            TextInput::make('admin_fee_value')
                ->label(__('finance.payment_references.payment_channels.fields.admin_fee_value'))
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),
            TextInput::make('min_amount')
                ->label(__('finance.payment_references.payment_channels.fields.min_amount'))
                ->numeric()
                ->minValue(0)
                ->nullable(),
            TextInput::make('max_amount')
                ->label(__('finance.payment_references.payment_channels.fields.max_amount'))
                ->numeric()
                ->minValue(0)
                ->nullable(),
            TextInput::make('account_number')
                ->label(__('finance.payment_references.payment_channels.fields.account_number'))
                ->maxLength(60)
                ->nullable()
                ->visible(static fn (Get $get): bool => $get('provider') === FinPaymentChannel::PROVIDER_INTERNAL),
            TextInput::make('account_holder')
                ->label(__('finance.payment_references.payment_channels.fields.account_holder'))
                ->maxLength(120)
                ->nullable()
                ->visible(static fn (Get $get): bool => $get('provider') === FinPaymentChannel::PROVIDER_INTERNAL),
            Textarea::make('instructions')
                ->label(__('finance.payment_references.payment_channels.fields.instructions'))
                ->rows(3)
                ->nullable()
                ->columnSpanFull(),
            Checkbox::make('is_default')
                ->label(__('finance.payment_references.payment_channels.fields.is_default'))
                ->default(false),
            Checkbox::make('is_active')
                ->label(__('finance.payment_references.payment_channels.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->defaultPaginationPageOption(25)
            ->columns([
                ImageColumn::make('logo_path')
                    ->label(__('finance.payment_references.payment_channels.fields.logo'))
                    ->disk('public')
                    ->height(32)
                    ->square(),
                TextColumn::make('code')
                    ->label(__('finance.payment_references.payment_channels.fields.code'))
                    ->fontFamily(FontFamily::Mono)
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.payment_references.payment_channels.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('paymentMethod.name')
                    ->label(__('finance.payment_references.payment_channels.fields.payment_method'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('channel_category')
                    ->label(__('finance.payment_references.payment_channels.fields.channel_category'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => FinPaymentChannel::categoryOptions()[$state ?? ''] ?? (string) $state)
                    ->color(static fn (?string $state): string => match ($state) {
                        FinPaymentChannel::CATEGORY_QRIS => 'success',
                        FinPaymentChannel::CATEGORY_EWALLET => 'info',
                        FinPaymentChannel::CATEGORY_VA => 'primary',
                        FinPaymentChannel::CATEGORY_RETAIL => 'warning',
                        FinPaymentChannel::CATEGORY_CARD => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('admin_fee_value')
                    ->label(__('finance.payment_references.payment_channels.fields.admin_fee'))
                    ->formatStateUsing(static fn (FinPaymentChannel $record): string => $record->formatAdminFeeLabel())
                    ->sortable(),
                ToggleColumn::make('is_default')
                    ->label(__('finance.payment_references.payment_channels.fields.is_default'))
                    ->alignCenter()
                    ->authorize(static fn (FinPaymentChannel $record): bool => static::canEdit($record))
                    ->updateStateUsing(static function (FinPaymentChannel $record, bool $state): bool {
                        if ($state) {
                            app(PaymentChannelService::class)->setDefaultChannel($record);
                        } else {
                            $record->forceFill(['is_default' => false])->save();
                        }

                        return $state;
                    }),
                ToggleColumn::make('is_active')
                    ->label(__('finance.payment_references.payment_channels.fields.is_active'))
                    ->alignCenter()
                    ->authorize(static fn (FinPaymentChannel $record): bool => static::canEdit($record)),
            ])
            ->filters([
                SelectFilter::make('channel_category')
                    ->label(__('finance.payment_references.payment_channels.filters.category'))
                    ->options(static fn (): array => FinPaymentChannel::categoryOptions())
                    ->placeholder(__('finance.payment_references.payment_channels.filters.all_categories')),
                SelectFilter::make('is_active')
                    ->label(__('finance.payment_references.payment_channels.filters.status'))
                    ->options(static fn (): array => [
                        '1' => __('finance.payment_references.status.active'),
                        '0' => __('finance.payment_references.status.inactive'),
                    ])
                    ->placeholder(__('finance.payment_references.payment_channels.filters.all_statuses'))
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if ($value === null || $value === '') {
                            return $query;
                        }

                        return $query->where('is_active', $value === '1');
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->after(static function (FinPaymentChannel $record): void {
                        if ($record->is_default) {
                            app(PaymentChannelService::class)->setDefaultChannel($record);
                        }
                    }),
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
                    ->label(__('finance.payment_references.actions.delete')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePaymentChannels::route('/'),
        ];
    }
}
