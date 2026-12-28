<?php

namespace App\Filament\Academic\Pages\Reports\Concerns;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\User;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Shared navigation placement, access control, and validated same-tab / new-tab
 * report submission helpers for the 3 SIM Akademik Kemahasiswaan > Laporan filter pages.
 */
trait InteractsWithKemahasiswaanReportPage
{
    use InteractsWithForms;

    /**
     * Report parameter form state bag.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.laporan';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    /**
     * Validate form state and redirect to the authenticated report route in the same tab.
     */
    public function showReport(): RedirectResponse|Redirector
    {
        $state = $this->form->getState();

        return redirect()->to($this->buildReportUrl($state));
    }

    /**
     * Validate form state first, then dispatch a browser event to open the report in a new tab.
     */
    public function openInNewTab(): void
    {
        $state = $this->form->getState();
        $this->dispatch('open-report-tab', url: $this->buildReportUrl($state));
    }

    /**
     * Build the target output URL from validated form state.
     *
     * @param  array<string, mixed>  $state
     */
    abstract protected function buildReportUrl(array $state): string;
}
