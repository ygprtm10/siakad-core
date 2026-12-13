<?php

namespace App\Http\Middleware;

use App\Services\Admission\PmbReferralTrackingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Captures incoming ?ref= query parameters on public PMB routes into session
 * for website referral attribution and admission referrer pre-filling.
 */
class CapturePmbReferral
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            app(PmbReferralTrackingService::class)->captureFromRequest($request);
        } catch (\Throwable) {
            // Gracefully ignore when reference tables are not yet migrated.
        }

        return $next($request);
    }
}
