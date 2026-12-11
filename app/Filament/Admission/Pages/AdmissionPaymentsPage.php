<?php

namespace App\Filament\Admission\Pages;

use App\Enums\InvoiceStatus;
use App\Exceptions\AdmissionException;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\User;
use App\Services\Admission\AdmissionPaymentService;
use App\Settings\FinanceSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Applicant payment page for admission form and re-registration invoices (Midtrans Snap & manual fallback).
 */
class AdmissionPaymentsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationLabel(): string
    {
        return __('admission.portal.payments.navigation_label');
    }

    public function getTitle(): string
    {
        return __('admission.portal.payments.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $applicant = $this->getCurrentApplicant();

                return Invoice::query()
                    ->with(['feeType', 'payments'])
                    ->where('applicant_id', $applicant?->getKey() ?? 0);
            })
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
                TextColumn::make('admin_fee')
                    ->label(__('admission.payments.fields.admin_fee'))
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
                Action::make('pay_midtrans')
                    ->label(__('admission.actions.pay_midtrans'))
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('primary')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid && (float) $record->net_amount > 0)
                    ->action(static function (Invoice $record): void {
                        try {
                            $payment = app(AdmissionPaymentService::class)->createMidtransSnapTransaction($record);

                            Notification::make()
                                ->title(__('admission.notifications.snap_token_created'))
                                ->body(__('admission.notifications.snap_token_body', [
                                    'order_id' => $payment->midtrans_order_id,
                                    'token' => $payment->midtrans_snap_token,
                                ]))
                                ->success()
                                ->send();
                        } catch (AdmissionException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('upload_manual_proof')
                    ->label(__('admission.actions.upload_manual_proof'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('gray')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid
                        && app(FinanceSettings::class)->enable_manual_transfer)
                    ->form([
                        FileUpload::make('proof_file_path')
                            ->label(__('admission.payments.fields.proof_file'))
                            ->directory('payment-proofs')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(4096)
                            ->required(),
                        Textarea::make('notes')
                            ->label(__('admission.payments.fields.notes'))
                            ->rows(2),
                    ])
                    ->action(static function (Invoice $record, array $data): void {
                        try {
                            app(AdmissionPaymentService::class)->submitManualPaymentProof(
                                $record,
                                (string) $data['proof_file_path'],
                                $data['notes'] ?? null,
                            );

                            Notification::make()
                                ->title(__('admission.notifications.manual_proof_uploaded'))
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

    /**
     * Resolve the currently authenticated user's applicant record.
     */
    private function getCurrentApplicant(): ?Applicant
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Applicant::query()->where('user_id', $user->getKey())->first();
    }
}
