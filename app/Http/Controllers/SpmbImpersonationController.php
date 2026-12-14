<?php

namespace App\Http\Controllers;

use App\Filament\Spmb\Pages\LoginAsPage;
use App\Services\Admission\ApplicantImpersonationService;
use Illuminate\Http\RedirectResponse;

/**
 * Handles exiting SPMB Login As applicant impersonation from /spmbfront and restoring the admin session.
 */
class SpmbImpersonationController extends Controller
{
    /**
     * Clear the impersonated applicant session, restore the admin session, and redirect to /spmb/set-loginas.
     */
    public function leave(ApplicantImpersonationService $impersonationService): RedirectResponse
    {
        $restoredUser = $impersonationService->leaveImpersonation();

        if ($restoredUser === null) {
            return redirect()->to(url('/spmbfront'));
        }

        return redirect()->to(LoginAsPage::getUrl(panel: 'spmb'));
    }
}
