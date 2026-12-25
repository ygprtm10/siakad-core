<?php

namespace App\Filament\Resources\Admission\Applicants\RelationManagers;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\AdmissionException;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\User;
use App\Services\Admission\AdmissionPaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Manages applicant invoices with manual payment verification and fee waiver fallback actions.
 */
class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admission.payments.invoices_title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(__('admission.payments.fields.invoice_number'))
                    ->searchable(),
                TextColumn::make('blocking_stage')
                    ->label(__('admission.payments.fields.stage'))
                    ->badge(),
                TextColumn::make('gross_amount')
                    ->label(__('admission.payments.fields.gross_amount'))
                    ->money('IDR'),
                TextColumn::make('discount_amount')
                    ->label(__('admission.payments.fields.discount_amount'))
                    ->money('IDR'),
                TextColumn::make('total_payable')
                    ->label(__('admission.payments.fields.total_payable'))
                    ->money('IDR'),
                TextColumn::make('status')
                    ->label(__('admission.payments.fields.status'))
                    ->badge(),
                TextColumn::make('paid_at')
                    ->label(__('admission.payments.fields.paid_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('approve_manual_payment')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('admission.actions.approve_manual_payment'))
                    ->label(__('admission.actions.approve_manual_payment'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid
                        && $record->payments()
                            ->where('payment_method', PaymentMethod::ManualTransfer->value)
                            ->where('status', PaymentStatus::Pending->value)
                            ->exists())
                    ->requiresConfirmation()
                    ->action(static function (Invoice $record): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            /** @var Payment $payment */
                            $payment = $record->payments()
                                ->where('payment_method', PaymentMethod::ManualTransfer->value)
                                ->where('status', PaymentStatus::Pending->value)
                                ->latest()
                                ->firstOrFail();

                            app(AdmissionPaymentService::class)->verifyManualPayment($payment, $actor, true);

                            Notification::make()
                                ->title(__('admission.notifications.payment_verified'))
                                ->success()
                                ->send();
                        } catch (AdmissionException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject_manual_payment')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('admission.actions.reject_manual_payment'))
                    ->label(__('admission.actions.reject_manual_payment'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid
                        && $record->payments()
                            ->where('payment_method', PaymentMethod::ManualTransfer->value)
                            ->where('status', PaymentStatus::Pending->value)
                            ->exists())
                    ->form([
                        Textarea::make('notes')
                            ->label(__('admission.payments.fields.notes'))
                            ->required()
                            ->rows(2),
                    ])
                    ->action(static function (Invoice $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            /** @var Payment $payment */
                            $payment = $record->payments()
                                ->where('payment_method', PaymentMethod::ManualTransfer->value)
                                ->where('status', PaymentStatus::Pending->value)
                                ->latest()
                                ->firstOrFail();

                            app(AdmissionPaymentService::class)->verifyManualPayment($payment, $actor, false, $data['notes']);

                            Notification::make()
                                ->title(__('admission.notifications.payment_rejected'))
                                ->warning()
                                ->send();
                        } catch (AdmissionException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('waive_fee')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('admission.actions.waive_fee'))
                    ->label(__('admission.actions.waive_fee'))
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->color('info')
                    ->visible(static fn (Invoice $record): bool => ! $record->status->isSettled())
                    ->form([
                        Textarea::make('reason')
                            ->label(__('admission.payments.fields.waived_reason'))
                            ->required()
                            ->rows(2),
                    ])
                    ->action(static function (Invoice $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(AdmissionPaymentService::class)->waiveInvoice($record, $actor, $data['reason']);

                            Notification::make()
                                ->title(__('admission.notifications.invoice_waived'))
                                ->success()
                                ->send();
                        } catch (AdmissionException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
