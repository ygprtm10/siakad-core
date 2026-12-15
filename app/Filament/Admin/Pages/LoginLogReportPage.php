<?php

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\LoginLogResource;
use App\Models\Gate\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Parameter-only User Login Log Report page (Laporan > Log Login User / repp-log)
 * routing to the standalone print-ready HTML, PDF, and CSV output controller endpoint.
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
     * Report parameter form state bag.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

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
                Grid::make(['default' => 1, 'md' => 2])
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
                        DatePicker::make('start_date')
                            ->label(__('gate.login_log_report.filters.start_date'))
                            ->native(false)
                            ->live(),
                        DatePicker::make('end_date')
                            ->label(__('gate.login_log_report.filters.end_date'))
                            ->native(false)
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
     * Validate parameters and open the standalone report output endpoint in the current tab.
     */
    public function showReport(): RedirectResponse|Redirector
    {
        $this->form->getState();

        return redirect()->to($this->outputUrl);
    }

    /**
     * Build the authenticated standalone output URL for HTML, PDF, or CSV export.
     */
    #[Computed]
    public function outputUrl(): string
    {
        $params = array_filter([
            'role_id' => filled($this->data['role_id'] ?? null) ? (int) $this->data['role_id'] : null,
            'start_date' => filled($this->data['start_date'] ?? null) ? (string) $this->data['start_date'] : null,
            'end_date' => filled($this->data['end_date'] ?? null) ? (string) $this->data['end_date'] : null,
            'format' => (string) ($this->data['format'] ?? 'html'),
            'use_letterhead' => (bool) ($this->data['use_letterhead'] ?? true) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('admin.reports.login-logs.output', $params);
    }
}
