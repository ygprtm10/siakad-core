<?php

namespace App\Filament\Student\Pages;

use App\Enums\InvoiceStatus;
use App\Exceptions\FinanceException;
use App\Models\Academic\Student;
use App\Models\Finance\Invoice;
use App\Models\User;
use App\Services\Finance\ManualPaymentVerificationService;
use App\Services\Finance\MidtransSnapService;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal billing history page with Midtrans Snap "Pay Now" and manual transfer fallback actions.
 */
class StudentBillingPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('finance.student_portal.billing.navigation_label');
    }

    public function getTitle(): string
    {
        return __('finance.student_portal.billing.title');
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
                $student = $this->getCurrentStudent();

                return Invoice::query()
                    ->with(['academicPeriod', 'feeType', 'payments'])
                    ->where('student_id', $student?->getKey() ?? 0)
                    ->orderByDesc('id');
            })
            ->columns([
                TextColumn::make('invoice_number')
                    ->label(__('finance.invoices.fields.invoice_number'))
                    ->searchable(),
                TextColumn::make('academicPeriod.name')
                    ->label(__('finance.invoices.fields.academic_period')),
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
                TextColumn::make('gross_amount')
                    ->label(__('finance.invoices.fields.gross_amount'))
                    ->money('IDR'),
                TextColumn::make('discount_amount')
                    ->label(__('finance.invoices.fields.discount_amount'))
                    ->money('IDR'),
                TextColumn::make('admin_fee')
                    ->label(__('finance.invoices.fields.admin_fee'))
                    ->money('IDR'),
                TextColumn::make('total_payable')
                    ->label(__('finance.invoices.fields.total_payable'))
                    ->money('IDR'),
                TextColumn::make('due_date')
                    ->label(__('finance.invoices.fields.due_date'))
                    ->date()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('finance.invoices.fields.status'))
                    ->badge(),
                TextColumn::make('paid_at')
                    ->label(__('finance.invoices.fields.paid_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('finance.invoices.fields.status'))
                    ->options(InvoiceStatus::class),
            ])
            ->recordActions([
                Action::make('pay_now')
                    ->label(__('finance.actions.pay_now'))
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('primary')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid
                        && (float) $record->net_amount > 0.0)
                    ->action(static function (Invoice $record): void {
                        try {
                            $payment = app(MidtransSnapService::class)->createSnapTransaction($record);

                            Notification::make()
                                ->title(__('finance.notifications.snap_token_created'))
                                ->body(__('finance.notifications.snap_token_body', [
                                    'order_id' => $payment->midtrans_order_id,
                                    'token' => $payment->midtrans_snap_token,
                                ]))
                                ->success()
                                ->send();
                        } catch (FinanceException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('upload_manual_proof')
                    ->label(__('finance.actions.upload_manual_proof'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('gray')
                    ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid
                        && (float) $record->net_amount > 0.0
                        && app(FinanceSettings::class)->enable_manual_transfer)
                    ->modalDescription(static function (): string {
                        $accounts = app(FinanceSettings::class)->manual_bank_accounts;

                        if ($accounts === []) {
                            return __('finance.student_portal.billing.manual_transfer_hint');
                        }

                        $lines = collect($accounts)
                            ->map(static fn (array $account): string => sprintf(
                                '%s — %s (%s)',
                                (string) ($account['bank_name'] ?? ''),
                                (string) ($account['account_number'] ?? ''),
                                (string) ($account['account_holder'] ?? ''),
                            ))
                            ->implode(' | ');

                        return __('finance.student_portal.billing.manual_transfer_accounts', ['accounts' => $lines]);
                    })
                    ->form([
                        FileUpload::make('proof_file_path')
                            ->label(__('finance.payments.fields.proof_file'))
                            ->directory('payment-proofs')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(4096)
                            ->required(),
                        Textarea::make('notes')
                            ->label(__('finance.payments.fields.notes'))
                            ->rows(2),
                    ])
                    ->action(static function (Invoice $record, array $data): void {
                        try {
                            $actor = Auth::user();
                            app(ManualPaymentVerificationService::class)->submitProof(
                                $record,
                                (string) $data['proof_file_path'],
                                filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                                $actor instanceof User ? $actor : null,
                            );

                            Notification::make()
                                ->title(__('finance.notifications.manual_proof_uploaded'))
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

    /**
     * Resolve the currently authenticated user's student record.
     */
    private function getCurrentStudent(): ?Student
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Student::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }
}
