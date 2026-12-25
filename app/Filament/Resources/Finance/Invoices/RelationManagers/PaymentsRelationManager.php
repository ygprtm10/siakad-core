<?php

namespace App\Filament\Resources\Finance\Invoices\RelationManagers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\FinanceException;
use App\Models\Finance\Payment;
use App\Models\User;
use App\Services\Finance\ManualPaymentVerificationService;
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
 * Displays payment attempts for an invoice with Finance Admin manual transfer verification actions.
 */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('finance.invoices.relations.payments');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment_method')
                    ->label(__('finance.payments.fields.payment_method'))
                    ->badge(),
                TextColumn::make('midtrans_order_id')
                    ->label(__('finance.payments.fields.midtrans_order_id'))
                    ->placeholder('-'),
                TextColumn::make('amount_paid')
                    ->label(__('finance.payments.fields.amount_paid'))
                    ->money('IDR'),
                TextColumn::make('admin_fee_paid')
                    ->label(__('finance.payments.fields.admin_fee_paid'))
                    ->money('IDR'),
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
                    ->requiresConfirmation()
                    ->action(static function (Payment $record): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(ManualPaymentVerificationService::class)->approve($record, $actor);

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
                            app(ManualPaymentVerificationService::class)->reject($record, $actor, (string) $data['reason']);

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
}
