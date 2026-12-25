<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentFinanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * Dedicated left sub-navigation page ("Riwayat Keuangan", heading "Keuangan",
 * subheading "Riwayat Keuangan Mahasiswa") on StudentResource featuring:
 * - Tab Tagihan & VA (active Virtual Accounts + selectable Tagihan Belum Lunas)
 * - Tab Pembayaran (Pembayaran + printable Kwitansi Pembayaran + Tagihan Lunas)
 * - Generate Virtual Account channel-picker modal locking Midtrans Snap enabled_payments.
 */
class ManageStudentFinanceHistory extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected string $view = 'filament.academic.pages.students.manage-student-finance-history';

    public string $activeTab = 'bills';

    /**
     * Checked unpaid bill IDs bound to native Filament checkboxes in Tab Tagihan & VA.
     *
     * @var list<int|string>
     */
    public array $selectedBillIds = [];

    public bool $selectAllBills = false;

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $financeViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.finance_history');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_finance.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_finance.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_finance.breadcrumb');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Student) {
            return false;
        }

        return StudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->loadFinanceData();
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['bills', 'payments'], true) ? $tab : 'bills';
    }

    public function updatedSelectAllBills(bool $checked): void
    {
        if ($checked) {
            $this->selectedBillIds = array_values(array_map(
                static fn (array $bill): string => (string) $bill['id'],
                $this->financeViewData['unpaid_bills'] ?? [],
            ));
        } else {
            $this->selectedBillIds = [];
        }
    }

    public function updatedSelectedBillIds(): void
    {
        $totalUnpaid = count($this->financeViewData['unpaid_bills'] ?? []);
        $this->selectAllBills = $totalUnpaid > 0 && count($this->selectedBillIds) >= $totalUnpaid;
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_finance.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
            Action::make('generateVirtualAccount')
                ->label(__('academic.student_finance.actions.generate_va'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->modalHeading(__('academic.student_finance.modal.heading'))
                ->modalDescription(__('academic.student_finance.modal.description'))
                ->modalWidth('3xl')
                ->modalSubmitActionLabel(__('academic.student_finance.modal.submit'))
                ->modalCancelActionLabel(__('academic.student_finance.modal.cancel'))
                ->fillForm(function (): array {
                    $defaultBills = $this->selectedBillIds !== []
                        ? array_values(array_map(static fn (mixed $id): string => (string) $id, $this->selectedBillIds))
                        : array_values(array_map(
                            static fn (array $bill): string => (string) $bill['id'],
                            $this->financeViewData['unpaid_bills'] ?? [],
                        ));

                    return [
                        'bill_ids' => $defaultBills,
                        'channel_code' => 'qris',
                    ];
                })
                ->schema([
                    CheckboxList::make('bill_ids')
                        ->label(__('academic.student_finance.modal.select_bills'))
                        ->options(fn (): array => $this->financeViewData['unpaid_bill_options'] ?? [])
                        ->required()
                        ->minItems(1)
                        ->columns(1),
                    Hidden::make('channel_code')
                        ->default('qris')
                        ->required()
                        ->live(),
                    SchemaView::make('filament.academic.components.finance-channel-picker')
                        ->viewData(fn (Get $get): array => [
                            'channels' => $this->financeViewData['channels'] ?? [],
                            'selectedChannel' => (string) ($get('channel_code') ?: 'qris'),
                        ]),
                ])
                ->action(function (array $data): void {
                    if (! $this->record instanceof Student) {
                        return;
                    }

                    $billIds = is_array($data['bill_ids'] ?? null) ? $data['bill_ids'] : [];
                    $channelCode = (string) ($data['channel_code'] ?? '');

                    try {
                        $va = app(StudentFinanceService::class)->generateVirtualAccount(
                            student: $this->record,
                            billIds: $billIds,
                            channelCode: $channelCode,
                            userId: Auth::id(),
                        );

                        $this->selectedBillIds = [];
                        $this->selectAllBills = false;
                        $this->activeTab = 'bills';
                        $this->loadFinanceData();

                        Notification::make()
                            ->success()
                            ->title(__('academic.student_finance.notifications.va_generated_title'))
                            ->body(__('academic.student_finance.notifications.va_generated_body', [
                                'channel' => $va->payment_channel_label,
                                'va_code' => $va->va_code,
                                'total' => app(StudentFinanceService::class)->formatRupiah($va->total_amount),
                            ]))
                            ->send();
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();
                    }
                }),
        ];
    }

    public function loadFinanceData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->financeViewData = app(StudentFinanceService::class)
            ->buildFinanceViewData($this->record);
    }
}
