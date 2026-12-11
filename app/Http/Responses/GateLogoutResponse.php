<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Centralized Filament logout response redirecting users from any panel back to /gate/login.
 */
class GateLogoutResponse implements LogoutResponseContract
{
    /**
     * Create an HTTP response redirecting to the centralized Gate login page.
     */
    public function toResponse($request): RedirectResponse|Redirector
    {
        return redirect()->to(
            Filament::getPanel('gate')->getLoginUrl() ?? url('/gate/login'),
        );
    }
}
