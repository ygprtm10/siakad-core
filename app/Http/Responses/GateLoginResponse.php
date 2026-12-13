<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Panel-aware Filament login response landing internal/student users on /gate
 * and applicant users on the dedicated /spmbfront panel.
 */
class GateLoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response redirecting authenticated users to their designated panel home.
     */
    public function toResponse($request): RedirectResponse|Redirector
    {
        session()->forget('url.intended');

        if (Filament::getCurrentPanel()?->getId() === 'spmbfront') {
            return redirect()->to(
                Filament::getPanel('spmbfront')->getUrl() ?? url('/spmbfront'),
            );
        }

        return redirect()->to(
            Filament::getPanel('gate')->getUrl() ?? url('/gate'),
        );
    }
}
