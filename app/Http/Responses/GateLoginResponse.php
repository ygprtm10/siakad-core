<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Centralized Filament login response landing authenticated users on the /gate module launcher.
 */
class GateLoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response redirecting authenticated users to the Gate panel dashboard.
     */
    public function toResponse($request): RedirectResponse|Redirector
    {
        session()->forget('url.intended');

        return redirect()->to(
            Filament::getPanel('gate')->getUrl() ?? url('/gate'),
        );
    }
}
