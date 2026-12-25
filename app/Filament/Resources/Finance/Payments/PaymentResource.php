<?php

namespace App\Filament\Resources\Finance\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\FinanceException;
use App\Filament\Resources\Finance\Payments\Pages\ListPayments;
use App\Models\Finance\Payment;
use App\Models\User;
use App\Services\Finance\ManualPaymentVerificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Filament resource for monitoring payment transactions and verifying manual bank transfers.
 */
class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.payments.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.payments.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.payments.plural_label');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('invoice.invoice_number')
                    ->label(__('finance.invoices.fields.invoice_number'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('payer_name')
                    ->label(__('finance.invoices.fields.payer'))
                    ->getStateUsing(static fn (Payment $record): string => $record->invoice?->student?->full_name
                        ?? $record->invoice?->applicant?->full_name
                        ?? '-'),
                TextColumn::make('payment_method')
                    ->label(__('finance.payments.fields.payment_method'))
                    ->badge(),
                TextColumn::make('midtrans_order_id')
                    ->label(__('finance.payments.fields.midtrans_order_id'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('amount_paid')
                    ->label(__('finance.payments.fields.amount_paid'))
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('admin_fee_paid')
                    ->label(__('finance.payments.fields.admin_fee_paid'))
                    ->money('IDR'),
                TextColumn::make('proof_file_path')
                    ->label(__('finance.payments.fields.proof_file'))
                    ->placeholder('-')
                    ->limit(30),
                TextColumn::make('status')
                    ->label(__('finance.payments.fields.status'))
                    ->badge(),
                TextColumn::make('verifiedByUser.name')
                    ->label(__('finance.payments.fields.verified_by'))
                    ->placeholder('-'),
                TextColumn::make('verified_at')
                    ->label(__('finance.payments.fields.verified_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('payment_method')
                    ->label(__('finance.payments.fields.payment_method'))
                    ->options(PaymentMethod::class),
                SelectFilter::make('status')
                    ->label(__('finance.payments.fields.status'))
                    ->options(PaymentStatus::class),
            ])
            ->recordActions([
                Action::make('approve_manual')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('finance.actions.approve_manual_payment'))
                    ->label(__('finance.actions.approve_manual_payment'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(static fn (Payment $record): bool => $record->payment_method === PaymentMethod::ManualTransfer
                        && $record->status === PaymentStatus::Pending)
                    ->form([
                        Textarea::make('notes')
                            ->label(__('finance.payments.fields.notes'))
                            ->rows(2),
                    ])
                    ->action(static function (Payment $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(ManualPaymentVerificationService::class)->approve(
                                $record,
                                $actor,
                                filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                            );

                            Notification::make()
                                ->title(__('finance.notifications.payment_approved'))
                                ->success()
                                ->send();
                        } catch (FinanceException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject_manual')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('finance.actions.reject_manual_payment'))
                    ->label(__('finance.actions.reject_manual_payment'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(static fn (Payment $record): bool => $record->payment_method === PaymentMethod::ManualTransfer
                        && $record->status === PaymentStatus::Pending)
                    ->form([
                        Textarea::make('reason')
                            ->label(__('finance.payments.fields.notes'))
                            ->required()
                            ->rows(2),
                    ])
                    ->action(static function (Payment $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(ManualPaymentVerificationService::class)->reject(
                                $record,
                                $actor,
                                (string) $data['reason'],
                            );

                            Notification::make()
                                ->title(__('finance.notifications.payment_rejected'))
                                ->warning()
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

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
        ];
    }
}
