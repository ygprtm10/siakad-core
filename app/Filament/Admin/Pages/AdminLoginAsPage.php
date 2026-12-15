<?php

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Gate\AdminImpersonationService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Features\SupportRedirects\Redirector;
use UnitEnum;

/**
 * Native Filament 5 Admin Login As page (/admin/set-loginas) positioned at the far right
 * of the /admin topbar so administrators can securely impersonate active users with roles.
 *
 * @property-read Schema $form
 */
class AdminLoginAsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'set-loginas';

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 99;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.admin.pages.admin-login-as-page';

    /**
     * Form state bag for target user selection.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.admin_nav.login_as');
    }

    public function getTitle(): string|Htmlable
    {
        return __('gate.admin_login_as.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && $user->hasRole(UserRole::SuperAdmin->value);
    }

    public function mount(): void
    {
        $this->form->fill([
            'target_user_id' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('target_user_id')
                    ->label(__('gate.admin_login_as.fields.user'))
                    ->placeholder(__('gate.admin_login_as.fields.user_placeholder'))
                    ->options(static fn (): array => app(AdminImpersonationService::class)->getInitialOptions(
                        excludeUserId: Auth::id(),
                    ))
                    ->getSearchResultsUsing(static fn (string $search): array => app(AdminImpersonationService::class)->searchUsers(
                        search: $search,
                        excludeUserId: Auth::id(),
                    ))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(AdminImpersonationService::class)->getOptionLabel(
                        is_int($value) || is_string($value) ? $value : null,
                    ))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false),
            ]);
    }

    /**
     * Provide formatted callout notice HTML without using Blade @php directives.
     */
    #[Computed]
    public function noticeDescription(): HtmlString
    {
        return new HtmlString(__('gate.admin_login_as.notice_html'));
    }

    /**
     * Authenticate into the selected active user's account and redirect to their panel.
     */
    public function loginAs(): RedirectResponse|Redirector|null
    {
        $state = $this->form->getState();
        $targetUserId = $state['target_user_id'] ?? null;

        if (! is_numeric($targetUserId)) {
            Notification::make()
                ->warning()
                ->title(__('gate.admin_login_as.errors.select_user_first'))
                ->send();

            return null;
        }

        $impersonator = Auth::user();
        $targetUser = User::query()->with('roles')->find((int) $targetUserId);

        if (! $impersonator instanceof User || ! $targetUser instanceof User) {
            Notification::make()
                ->danger()
                ->title(__('gate.admin_login_as.errors.ineligible_target'))
                ->send();

            return null;
        }

        try {
            $redirectUrl = app(AdminImpersonationService::class)->impersonateUser($impersonator, $targetUser);
        } catch (AuthorizationException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return null;
        }

        return redirect()->to($redirectUrl);
    }
}
