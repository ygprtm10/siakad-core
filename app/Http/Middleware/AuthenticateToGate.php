<?php

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;

/**
 * Shared Filament authentication middleware redirecting unauthenticated requests
 * across all panels to the centralized Gate SSO login endpoint (/gate/login).
 */
class AuthenticateToGate extends Authenticate
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo($request): ?string
    {
        return Filament::getPanel('gate')->getLoginUrl() ?? url('/gate/login');
    }
}
