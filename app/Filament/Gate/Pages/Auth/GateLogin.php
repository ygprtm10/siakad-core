<?php

namespace App\Filament\Gate\Pages\Auth;

use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Centralized Single Sign-On (SSO) login page on the Gate panel supporting
 * authentication via either Email or Username (NIM / NIDN / staff ID).
 */
class GateLogin extends Login
{
    #[Unexposed]
    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $user = Filament::auth()->user();

            if ($user instanceof \App\Models\User && $user->canAccessPanel(Filament::getPanel('gate'))) {
                redirect()->to(Filament::getPanel('gate')->getUrl() ?? url('/gate'));

                return;
            }

            if ($user instanceof \App\Models\User && $user->canAccessPanel(Filament::getPanel('spmbfront'))) {
                redirect()->to(Filament::getPanel('spmbfront')->getUrl() ?? url('/spmbfront'));

                return;
            }
        }

        $this->form->fill();
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getLoginFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ]);
    }

    /**
     * Build the combined Email or Username/NIM input field.
     */
    protected function getLoginFormComponent(): Component
    {
        return TextInput::make('login')
            ->label(__('gate.auth.fields.login'))
            ->placeholder(__('gate.auth.fields.login_placeholder'))
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    /**
     * Resolve authentication credentials dynamically by email format or username.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = trim((string) ($data['login'] ?? ''));
        $loginField = filter_var($login, FILTER_VALIDATE_EMAIL) !== false ? 'email' : 'username';

        return [
            $loginField => $login,
            'password' => $data['password'],
        ];
    }

    /**
     * Attach authentication failure validation errors to the unified login field.
     */
    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }

    #[Unexposed]
    public function getTitle(): string|Htmlable
    {
        return __('gate.auth.title');
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return __('filament-panels::auth/pages/login.multi_factor.heading');
        }

        return __('gate.auth.heading');
    }

    #[Unexposed]
    public function getSubheading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return __('filament-panels::auth/pages/login.multi_factor.subheading');
        }

        return __('gate.auth.subheading');
    }
}
