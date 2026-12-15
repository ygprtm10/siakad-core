<?php

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\LoginLogResource;
use App\Models\Gate\Role;
use App\Models\User;
use App\Services\Gate\LoginLogReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Filterable and printable User Login Log Report page (Laporan > Log Login User) supporting
 * inline preview, print-ready HTML tab, DomPDF export, and CSV download.
 *
 * @property-read Schema $form
 */
class LoginLogReportPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'repp-log';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.admin.pages.login-log-report-page';

    /**
     * Filter form state bag.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Whether the inline report preview table has been generated.
     */
    public bool $hasPreview = true;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.login_log_report.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('gate.login_log_report.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && (
                $user->hasRole(UserRole::SuperAdmin->value)
                || $user->can('ViewAny:AdminLoginLog')
                || $user->can('View:LoginLogReportPage')
            );
    }

    public function mount(): void
    {
        $this->form->fill([
            'role_id' => null,
            'start_date' => null,
            'end_date' => null,
            'format' => 'html',
            'use_letterhead' => true,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToLoginLogs')
                ->label(__('gate.login_log_report.actions.back_to_logs'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(LoginLogResource::getUrl('index')),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('gate.login_log_report.sections.filters'))
                    ->columns(['default' => 1, 'md' => 2, 'lg' => 4])
                    ->schema([
                        Select::make('role_id')
                            ->label(__('gate.login_log_report.filters.role'))
                            ->placeholder(__('gate.login_log_report.filters.all_roles'))
                            ->options(static fn (): array => Role::query()
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(static fn (Role $role): array => [$role->getKey() => $role->display_label])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->live(),
                        DatePicker::make('start_date')
                            ->label(__('gate.login_log_report.filters.start_date'))
                            ->native(false)
                            ->live(),
                        DatePicker::make('end_date')
                            ->label(__('gate.login_log_report.filters.end_date'))
                            ->native(false)
                            ->live(),
                        Select::make('format')
                            ->label(__('gate.login_log_report.filters.format'))
                            ->options([
                                'html' => __('gate.login_log_report.formats.html'),
                                'pdf' => __('gate.login_log_report.formats.pdf'),
                                'csv' => __('gate.login_log_report.formats.csv'),
                            ])
                            ->default('html')
                            ->required()
                            ->live(),
                        Checkbox::make('use_letterhead')
                            ->label(__('gate.login_log_report.filters.use_letterhead'))
                            ->default(true)
                            ->live()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Refresh the inline report preview table based on the active filter selections.
     */
    public function previewReport(): void
    {
        $this->hasPreview = true;
        unset($this->reportData, $this->exportUrl);
    }

    /**
     * Compute the print-ready report payload for the inline preview table.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function reportData(): array
    {
        $roleId = filled($this->data['role_id'] ?? null) ? (int) $this->data['role_id'] : null;
        $startDate = filled($this->data['start_date'] ?? null) ? (string) $this->data['start_date'] : null;
        $endDate = filled($this->data['end_date'] ?? null) ? (string) $this->data['end_date'] : null;
        $useLetterhead = (bool) ($this->data['use_letterhead'] ?? true);

        return app(LoginLogReportService::class)->buildReportPayload(
            roleId: $roleId,
            startDate: $startDate,
            endDate: $endDate,
            useLetterhead: $useLetterhead,
        );
    }

    /**
     * Build the authenticated export URL for opening HTML, PDF, or CSV output in a new browser tab.
     */
    #[Computed]
    public function exportUrl(): string
    {
        $params = array_filter([
            'role_id' => filled($this->data['role_id'] ?? null) ? (int) $this->data['role_id'] : null,
            'start_date' => filled($this->data['start_date'] ?? null) ? (string) $this->data['start_date'] : null,
            'end_date' => filled($this->data['end_date'] ?? null) ? (string) $this->data['end_date'] : null,
            'format' => (string) ($this->data['format'] ?? 'html'),
            'use_letterhead' => (bool) ($this->data['use_letterhead'] ?? true) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('admin.reports.login-logs.export', $params);
    }
}
