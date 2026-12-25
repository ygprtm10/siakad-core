<?php

namespace App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentMethods;

use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels\PaymentChannelResource;
use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentMethods\Pages\ManagePaymentMethods;
use App\Filament\Finance\Clusters\PaymentReferenceCluster;
use App\Models\Finance\FinPaymentChannel;
use App\Models\Finance\FinPaymentMethod;
use App\Services\Finance\PaymentChannelService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Modal-driven CRUD resource for Payment Method Settings (Pengaturan Metode Pembayaran / ms-switchingbank).
 */
class PaymentMethodResource extends Resource
{
    protected static ?string $cluster = PaymentReferenceCluster::class;

    protected static ?string $model = FinPaymentMethod::class;

    protected static ?string $slug = 'ms-switchingbank';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('finance.payment_references.payment_methods.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.payment_references.payment_methods.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.payment_references.payment_methods.plural_label');
    }

    public static function canDelete(Model $record): bool
    {
        if ($record instanceof FinPaymentMethod && $record->is_system) {
            return false;
        }

        return parent::canDelete($record);
    }

    /**
     * Eager load child channels and count to prevent N+1 queries.
     *
     * @return Builder<FinPaymentMethod>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('channels')
            ->withCount('channels');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('finance.payment_references.payment_methods.fields.code'))
                ->required()
                ->maxLength(20)
                ->disabled(static fn (?FinPaymentMethod $record): bool => (bool) $record?->is_system)
                ->dehydrated()
                ->unique(
                    table: FinPaymentMethod::class,
                    column: 'code',
                    ignoreRecord: true,
                ),
            TextInput::make('name')
                ->label(__('finance.payment_references.payment_methods.fields.name'))
                ->required()
                ->maxLength(120),
            Select::make('method_type')
                ->label(__('finance.payment_references.payment_methods.fields.method_type'))
                ->options(static fn (): array => FinPaymentMethod::methodTypeOptions())
                ->default(FinPaymentMethod::TYPE_OFFLINE)
                ->required(),
            TextInput::make('sort_order')
                ->label(__('finance.payment_references.payment_methods.fields.sort_order'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->required(),
            Checkbox::make('is_active')
                ->label(__('finance.payment_references.payment_methods.fields.is_active'))
                ->default(true),
            Checkbox::make('is_default')
                ->label(__('finance.payment_references.payment_methods.fields.is_default'))
                ->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.payment_references.payment_methods.fields.code'))
                    ->fontFamily(FontFamily::Mono)
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.payment_references.payment_methods.fields.name'))
                    ->weight(FontWeight::Medium)
                    ->description(static function (FinPaymentMethod $record): string {
                        $count = (int) ($record->channels_count ?? $record->channels->count());

                        if ($count === 0) {
                            return __('finance.payment_references.payment_methods.no_channels');
                        }

                        return __('finance.payment_references.payment_methods.channels_count', ['count' => $count]);
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('channels.name')
                    ->label(__('finance.payment_references.payment_methods.fields.channels'))
                    ->badge()
                    ->color('info')
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('-'),
                TextColumn::make('method_type')
                    ->label(__('finance.payment_references.payment_methods.fields.method_type'))
                    ->badge()
                    ->color(static fn (?string $state): string => match ($state) {
                        FinPaymentMethod::TYPE_ONLINE => 'success',
                        FinPaymentMethod::TYPE_H2H => 'info',
                        FinPaymentMethod::TYPE_DEPOSIT => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                ToggleColumn::make('is_default')
                    ->label(__('finance.payment_references.payment_methods.fields.is_default'))
                    ->alignCenter()
                    ->authorize(static fn (FinPaymentMethod $record): bool => static::canEdit($record))
                    ->updateStateUsing(static function (FinPaymentMethod $record, bool $state): bool {
                        if ($state) {
                            app(PaymentChannelService::class)->setDefaultMethod($record);
                        } else {
                            $record->forceFill(['is_default' => false])->save();
                        }

                        return $state;
                    }),
                ToggleColumn::make('is_active')
                    ->label(__('finance.payment_references.payment_methods.fields.is_active'))
                    ->alignCenter()
                    ->authorize(static fn (FinPaymentMethod $record): bool => static::canEdit($record)),
            ])
            ->recordActions([
                Action::make('addChannel')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('finance.payment_references.actions.add_channel'))
                    ->label(__('finance.payment_references.actions.add_channel'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->visible(static fn (FinPaymentMethod $record): bool => $record->provider === FinPaymentMethod::PROVIDER_INTERNAL)
                    ->modalHeading(static fn (FinPaymentMethod $record): string => __('finance.payment_references.payment_methods.add_channel_modal_heading', [
                        'method' => $record->name,
                    ]))
                    ->schema([
                        TextInput::make('code')
                            ->label(__('finance.payment_references.payment_channels.fields.code'))
                            ->required()
                            ->maxLength(40)
                            ->unique(
                                table: FinPaymentChannel::class,
                                column: 'code',
                                ignoreRecord: false,
                            ),
                        TextInput::make('name')
                            ->label(__('finance.payment_references.payment_channels.fields.name'))
                            ->required()
                            ->maxLength(120),
                        Select::make('channel_category')
                            ->label(__('finance.payment_references.payment_channels.fields.channel_category'))
                            ->options(static fn (): array => FinPaymentChannel::categoryOptions())
                            ->default(FinPaymentChannel::CATEGORY_BANK_TRANSFER)
                            ->required(),
                        TextInput::make('account_number')
                            ->label(__('finance.payment_references.payment_channels.fields.account_number'))
                            ->maxLength(60)
                            ->nullable(),
                        TextInput::make('account_holder')
                            ->label(__('finance.payment_references.payment_channels.fields.account_holder'))
                            ->maxLength(120)
                            ->nullable(),
                        FileUpload::make('logo_path')
                            ->label(__('finance.payment_references.payment_channels.fields.logo'))
                            ->disk('public')
                            ->directory('finance/channels')
                            ->visibility('public')
                            ->image()
                            ->maxSize(1024)
                            ->nullable()
                            ->columnSpanFull(),
                        Checkbox::make('is_active')
                            ->label(__('finance.payment_references.payment_channels.fields.is_active'))
                            ->default(true),
                    ])
                    ->action(static function (FinPaymentMethod $record, array $data): void {
                        $nextSortOrder = ((int) $record->channels()->max('sort_order')) + 1;

                        $channel = FinPaymentChannel::query()->create([
                            'fin_payment_method_id' => $record->getKey(),
                            'code' => trim((string) $data['code']),
                            'name' => trim((string) $data['name']),
                            'provider' => $record->provider,
                            'channel_category' => (string) ($data['channel_category'] ?? FinPaymentChannel::CATEGORY_BANK_TRANSFER),
                            'logo_path' => $data['logo_path'] ?? null,
                            'account_number' => filled($data['account_number'] ?? null) ? trim((string) $data['account_number']) : null,
                            'account_holder' => filled($data['account_holder'] ?? null) ? trim((string) $data['account_holder']) : null,
                            'admin_fee_type' => FinPaymentChannel::ADMIN_FEE_FIXED,
                            'admin_fee_value' => 0.00,
                            'is_default' => false,
                            'is_active' => (bool) ($data['is_active'] ?? true),
                            'sort_order' => $nextSortOrder,
                        ]);

                        Notification::make()
                            ->title(__('finance.payment_references.payment_methods.notifications.channel_added', [
                                'name' => $channel->name,
                            ]))
                            ->success()
                            ->send();
                    }),
                Action::make('manageChannels')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('finance.payment_references.actions.manage_midtrans_channels'))
                    ->label(__('finance.payment_references.actions.manage_midtrans_channels'))
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->color('info')
                    ->visible(static fn (FinPaymentMethod $record): bool => $record->provider === FinPaymentMethod::PROVIDER_MIDTRANS)
                    ->url(static fn (): string => PaymentChannelResource::getUrl('index')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->after(static function (FinPaymentMethod $record): void {
                        if ($record->is_default) {
                            app(PaymentChannelService::class)->setDefaultMethod($record);
                        }
                    }),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->hidden(static fn (FinPaymentMethod $record): bool => (bool) $record->is_system),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('finance.payment_references.actions.delete'))
                    ->action(static function (Collection $records): void {
                        $records
                            ->reject(static fn (FinPaymentMethod $record): bool => (bool) $record->is_system)
                            ->each(static fn (FinPaymentMethod $record): ?bool => $record->delete());
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePaymentMethods::route('/'),
        ];
    }
}
