<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Panel-aware Filament logout response redirecting spmbfront applicants back to /spmbfront/login
 * and all internal/student panels back to /gate/login.
 */
class GateLogoutResponse implements LogoutResponseContract
{
    /**
     * Create an HTTP response redirecting to the appropriate login page for the active panel.
     */
    public function toResponse($request): RedirectResponse|Redirector
    {
        if (Filament::getCurrentPanel()?->getId() === 'spmbfront') {
            return redirect()->to(
                Filament::getPanel('spmbfront')->getLoginUrl() ?? url('/spmbfront/login'),
            );
        }

        return redirect()->to(
            Filament::getPanel('gate')->getLoginUrl() ?? url('/gate/login'),
        );
    }
}
