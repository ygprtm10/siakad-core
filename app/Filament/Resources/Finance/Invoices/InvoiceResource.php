<?php

namespace App\Filament\Resources\Finance\Invoices;

use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Exceptions\FinanceException;
use App\Filament\Resources\Finance\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Finance\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Finance\Invoices\RelationManagers\InstallmentsRelationManager;
use App\Filament\Resources\Finance\Invoices\RelationManagers\PaymentsRelationManager;
use App\Models\Finance\Invoice;
use App\Models\User;
use App\Services\Finance\InvoiceSplitService;
use App\Services\Finance\ManualPaymentVerificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Filament resource for managing student and applicant invoices, bulk generation, and split installments (Termin).
 */
class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.invoices.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.invoices.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.invoices.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('finance.invoices.sections.details'))
                ->columns(2)
                ->schema([
                    TextInput::make('invoice_number')
                        ->label(__('finance.invoices.fields.invoice_number'))
                        ->disabled(),
                    Select::make('status')
                        ->label(__('finance.invoices.fields.status'))
                        ->options(InvoiceStatus::class)
                        ->disabled(),
                    Select::make('academic_period_id')
                        ->label(__('finance.invoices.fields.academic_period'))
                        ->relationship('academicPeriod', 'name')
                        ->disabled(),
                    Select::make('fee_type_id')
                        ->label(__('finance.invoices.fields.fee_type'))
                        ->relationship('feeType', 'name')
                        ->disabled(),
                    Select::make('blocking_stage')
                        ->label(__('finance.invoices.fields.blocking_stage'))
                        ->options(FeeBlockingStage::class)
                        ->disabled(),
                    DatePicker::make('due_date')
                        ->label(__('finance.invoices.fields.due_date'))
                        ->disabled(),
                    TextInput::make('gross_amount')
                        ->label(__('finance.invoices.fields.gross_amount'))
                        ->prefix('Rp')
                        ->disabled(),
                    TextInput::make('discount_amount')
                        ->label(__('finance.invoices.fields.discount_amount'))
                        ->prefix('Rp')
                        ->disabled(),
                    TextInput::make('net_amount')
                        ->label(__('finance.invoices.fields.net_amount'))
                        ->prefix('Rp')
                        ->disabled(),
                    TextInput::make('admin_fee')
                        ->label(__('finance.invoices.fields.admin_fee'))
                        ->prefix('Rp')
                        ->disabled(),
                    TextInput::make('total_payable')
                        ->label(__('finance.invoices.fields.total_payable'))
                        ->prefix('Rp')
                        ->disabled(),
                    TextInput::make('waived_reason')
                        ->label(__('finance.invoices.fields.waived_reason'))
                        ->disabled(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(__('finance.invoices.fields.invoice_number'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.nim')
                    ->label(__('finance.invoices.fields.nim'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('payer_name')
                    ->label(__('finance.invoices.fields.payer'))
                    ->getStateUsing(static fn (Invoice $record): string => $record->student?->full_name
                        ?? $record->applicant?->full_name
                        ?? '-'),
                TextColumn::make('academicPeriod.name')
                    ->label(__('finance.invoices.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('feeType.name')
                    ->label(__('finance.invoices.fields.fee_type')),
                TextColumn::make('installment_number')
                    ->label(__('finance.invoices.fields.installment'))
                    ->formatStateUsing(static fn (?int $state): string => $state !== null
                        ? __('finance.invoices.installment_badge', ['number' => $state])
                        : __('finance.invoices.full_invoice'))
                    ->badge()
                    ->color(static fn (?int $state): string => $state !== null ? 'info' : 'gray'),
                TextColumn::make('blocking_stage')
                    ->label(__('finance.invoices.fields.blocking_stage'))
                    ->badge(),
                TextColumn::make('net_amount')
                    ->label(__('finance.invoices.fields.net_amount'))
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('total_payable')
                    ->label(__('finance.invoices.fields.total_payable'))
                    ->money('IDR'),
                TextColumn::make('due_date')
                    ->label(__('finance.invoices.fields.due_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('finance.invoices.fields.status'))
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('finance.invoices.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
                SelectFilter::make('fee_type_id')
                    ->label(__('finance.invoices.fields.fee_type'))
                    ->relationship('feeType', 'name')
                    ->preload(),
                SelectFilter::make('blocking_stage')
                    ->label(__('finance.invoices.fields.blocking_stage'))
                    ->options(FeeBlockingStage::class),
                SelectFilter::make('status')
                    ->label(__('finance.invoices.fields.status'))
                    ->options(InvoiceStatus::class),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                Action::make('split_installments')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('finance.actions.split_installments'))
                    ->label(__('finance.actions.split_installments'))
                    ->icon(Heroicon::OutlinedScissors)
                    ->color('warning')
                    ->visible(static fn (Invoice $record): bool => $record->canBeSplit())
                    ->fillForm(static function (Invoice $record): array {
                        $netAmount = round((float) $record->net_amount, 2);
                        $firstHalf = round($netAmount / 2, 2);
                        $secondHalf = round($netAmount - $firstHalf, 2);
                        $firstDue = $record->due_date?->toDateString() ?? now()->addDays(14)->toDateString();
                        $secondDue = $record->due_date?->copy()->addDays(60)->toDateString() ?? now()->addDays(74)->toDateString();

                        return [
                            'installments' => [
                                [
                                    'amount' => $firstHalf,
                                    'due_date' => $firstDue,
                                    'blocking_stage' => FeeBlockingStage::StudyPlan->value,
                                ],
                                [
                                    'amount' => $secondHalf,
                                    'due_date' => $secondDue,
                                    'blocking_stage' => FeeBlockingStage::FinalExam->value,
                                ],
                            ],
                        ];
                    })
                    ->form([
                        Repeater::make('installments')
                            ->label(__('finance.invoices.fields.installment_plan'))
                            ->minItems(2)
                            ->columns(3)
                            ->schema([
                                TextInput::make('amount')
                                    ->label(__('finance.invoices.fields.installment_amount'))
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(1)
                                    ->required(),
                                DatePicker::make('due_date')
                                    ->label(__('finance.invoices.fields.due_date'))
                                    ->required(),
                                Select::make('blocking_stage')
                                    ->label(__('finance.invoices.fields.blocking_stage'))
                                    ->options(FeeBlockingStage::class)
                                    ->required(),
                            ])
                            ->required(),
                    ])
                    ->action(static function (Invoice $record, array $data): void {
                        try {
                            $actor = Auth::user();
                            $children = app(InvoiceSplitService::class)->split(
                                $record,
                                $data['installments'] ?? [],
                                $actor instanceof User ? $actor : null,
                            );

                            Notification::make()
                                ->title(__('finance.notifications.invoice_split_success', ['count' => $children->count()]))
                                ->success()
                                ->send();
                        } catch (FinanceException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('waive_invoice')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('finance.actions.waive_invoice'))
                    ->label(__('finance.actions.waive_invoice'))
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->color('info')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid)
                    ->form([
                        Textarea::make('reason')
                            ->label(__('finance.invoices.fields.waived_reason'))
                            ->required()
                            ->rows(2),
                    ])
                    ->action(static function (Invoice $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(ManualPaymentVerificationService::class)->waiveInvoice(
                                $record,
                                $actor,
                                (string) $data['reason'],
                            );

                            Notification::make()
                                ->title(__('finance.notifications.invoice_waived'))
                                ->success()
                                ->send();
                        } catch (FinanceException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            InstallmentsRelationManager::class,
            PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }
}
