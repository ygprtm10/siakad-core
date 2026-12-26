<?php

namespace App\Filament\Student\Pages;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\FinanceException;
use App\Models\Academic\Student;
use App\Models\Finance\Invoice;
use App\Models\User;
use App\Services\Finance\AcademicBlockingService;
use App\Services\Finance\ManualPaymentVerificationService;
use App\Services\Finance\MidtransSnapService;
use App\Settings\FinanceSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Student Portal Tuition & Billing Custom Page (/student):
 * summary KPI cards, structured invoice & Termin cards with blocking badges,
 * Midtrans Snap "Pay Now" action, and manual bank transfer proof upload.
 */
class StudentBillingPage extends Page
{
    use HasStudentNavigation;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.student.pages.student-billing-page';

    public string $statusFilter = 'all';

    /**
     * Recently generated Midtrans Snap metadata keyed by invoice ID.
     *
     * @var array<int, array{order_id: string, token: string}>
     */
    public array $snapTransactions = [];

    public static function getNavigationLabel(): string
    {
        return __('finance.student_portal.billing.navigation_label');
    }

    public function getTitle(): string
    {
        return __('finance.student_portal.billing.title');
    }

    /**
     * Initialize Midtrans Snap payment for an unpaid invoice.
     */
    public function payInvoice(int $invoiceId): void
    {
        $student = $this->student;

        if ($student === null) {
            return;
        }

        $invoice = Invoice::query()
            ->where('student_id', $student->getKey())
            ->whereKey($invoiceId)
            ->first();

        if ($invoice === null || $invoice->status !== InvoiceStatus::Unpaid || (float) $invoice->net_amount <= 0.0) {
            return;
        }

        try {
            $payment = app(MidtransSnapService::class)->createSnapTransaction($invoice);

            $this->snapTransactions[$invoice->getKey()] = [
                'order_id' => (string) $payment->midtrans_order_id,
                'token' => (string) $payment->midtrans_snap_token,
            ];

            unset($this->invoiceCards);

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
    }

    /**
     * Filament modal Action for uploading manual bank transfer proof for an unpaid invoice.
     */
    public function uploadManualProofAction(): Action
    {
        return Action::make('uploadManualProof')
            ->label(__('finance.actions.upload_manual_proof'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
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
            ->action(function (array $data, array $arguments): void {
                $student = $this->student;
                $invoiceId = (int) ($arguments['invoice_id'] ?? 0);

                if ($student === null || $invoiceId <= 0) {
                    return;
                }

                $invoice = Invoice::query()
                    ->where('student_id', $student->getKey())
                    ->whereKey($invoiceId)
                    ->first();

                if ($invoice === null) {
                    return;
                }

                try {
                    $actor = Auth::user();
                    app(ManualPaymentVerificationService::class)->submitProof(
                        $invoice,
                        (string) $data['proof_file_path'],
                        filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                        $actor instanceof User ? $actor : null,
                    );

                    unset($this->invoiceCards, $this->billingSummary);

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
            });
    }

    /**
     * Resolve the currently authenticated student record.
     */
    #[Computed]
    public function student(): ?Student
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

    /**
     * Financial clearance summary cards computed via AcademicBlockingService.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function billingSummary(): array
    {
        $student = $this->student;

        if ($student === null) {
            return [
                'period_name' => '-',
                'total_outstanding_label' => 'Rp 0',
                'unpaid_count' => 0,
                'krs_eligible' => false,
                'exam_eligible' => false,
            ];
        }

        $summary = app(AcademicBlockingService::class)->getStudentClearanceSummary($student);

        return [
            'period_name' => $summary['academic_period']?->name ?? '-',
            'total_outstanding_label' => 'Rp '.number_format((float) $summary['total_outstanding'], 0, ',', '.'),
            'unpaid_count' => (int) $summary['unpaid_invoice_count'],
            'krs_eligible' => (bool) $summary['krs']['eligible'],
            'exam_eligible' => (bool) $summary['exam_card']['eligible'],
        ];
    }

    /**
     * Structured student invoices & Termin (installment) cards.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function invoiceCards(): array
    {
        $student = $this->student;

        if ($student === null) {
            return [];
        }

        $canManualTransfer = (bool) app(FinanceSettings::class)->enable_manual_transfer;

        return Invoice::query()
            ->with(['academicPeriod', 'feeType', 'payments'])
            ->where('student_id', $student->getKey())
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->orderByDesc('id')
            ->get()
            ->map(function (Invoice $invoice) use ($canManualTransfer): array {
                $latestSnap = $invoice->payments
                    ->where('payment_method', PaymentMethod::MidtransSnap)
                    ->sortByDesc('id')
                    ->first();

                $sessionSnap = $this->snapTransactions[$invoice->getKey()] ?? null;
                $canPay = $invoice->status === InvoiceStatus::Unpaid && (float) $invoice->net_amount > 0.0;

                return [
                    'id' => $invoice->getKey(),
                    'invoice_number' => $invoice->invoice_number,
                    'period_name' => $invoice->academicPeriod?->name ?? '-',
                    'fee_type_name' => $invoice->feeType?->name ?? '-',
                    'installment_label' => $invoice->installment_number !== null
                        ? __('finance.invoices.installment_badge', ['number' => $invoice->installment_number])
                        : __('finance.invoices.full_invoice'),
                    'is_installment' => $invoice->installment_number !== null,
                    'blocking_stage_label' => $invoice->blocking_stage?->getLabel() ?? '-',
                    'blocking_stage_color' => $invoice->blocking_stage?->getColor() ?? 'gray',
                    'gross_label' => 'Rp '.number_format((float) $invoice->gross_amount, 0, ',', '.'),
                    'discount_label' => 'Rp '.number_format((float) $invoice->discount_amount, 0, ',', '.'),
                    'admin_fee_label' => 'Rp '.number_format((float) $invoice->admin_fee, 0, ',', '.'),
                    'total_payable_label' => 'Rp '.number_format((float) $invoice->total_payable, 0, ',', '.'),
                    'due_date_label' => $invoice->due_date?->translatedFormat('d M Y') ?? '-',
                    'status_label' => $invoice->status->getLabel(),
                    'status_color' => $invoice->status->getColor(),
                    'can_pay_midtrans' => $canPay,
                    'can_manual_transfer' => $canPay && $canManualTransfer,
                    'snap_order_id' => $sessionSnap['order_id'] ?? $latestSnap?->midtrans_order_id,
                    'snap_token' => $sessionSnap['token'] ?? $latestSnap?->midtrans_snap_token,
                ];
            })
            ->values()
            ->all();
    }
}
