<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Admin\Pages\AdminLoginAsPage;
use App\Http\Controllers\Controller;
use App\Services\Gate\AdminImpersonationService;
use Illuminate\Http\RedirectResponse;

/**
 * Handles exiting Admin Login As impersonation and returning to the /admin panel.
 */
class AdminImpersonationController extends Controller
{
    /**
     * Clear the admin_impersonator_id session key, restore the original admin session,
     * and redirect back to /admin/set-loginas.
     */
    public function leave(AdminImpersonationService $impersonationService): RedirectResponse
    {
        $restoredUser = $impersonationService->leaveImpersonation();

        if ($restoredUser === null) {
            return redirect()->to(url('/gate'));
        }

        return redirect()->to(AdminLoginAsPage::getUrl(panel: 'admin'));
    }
}
