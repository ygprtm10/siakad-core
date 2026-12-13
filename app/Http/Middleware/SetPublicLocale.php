<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Settings\CampusSettings;
use Closure;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the active bilingual locale (ID / EN) for public PMB storefront routes.
 */
class SetPublicLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sessionLocale = $request->session()->get('locale');
        $user = Auth::user();
        $userLocale = $user instanceof User ? $user->locale : null;

        $defaultLocale = config('app.locale', 'id');

        try {
            $campusDefault = app(CampusSettings::class)->default_locale;

            if (in_array($campusDefault, ['id', 'en'], true)) {
                $defaultLocale = $campusDefault;
            }
        } catch (\Throwable) {
            // Fall back cleanly to application default locale when settings table is not yet initialized.
        }

        $candidate = is_string($sessionLocale) && in_array($sessionLocale, ['id', 'en'], true)
            ? $sessionLocale
            : (is_string($userLocale) && in_array($userLocale, ['id', 'en'], true) ? $userLocale : $defaultLocale);

        app()->setLocale($candidate);

        FilamentColor::register([
            'primary' => Color::Indigo,
        ]);

        return $next($request);
    }
}
