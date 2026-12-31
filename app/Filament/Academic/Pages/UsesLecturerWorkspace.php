<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use Filament\Livewire\Concerns\HasUserMenu;
use Filament\Support\Components\Attributes\Unexposed;

trait UsesLecturerWorkspace
{
    use HasUserMenu;

    private function usesLecturerPortal(): bool
    {
        $user = auth()->user();

        return $user?->hasRole(UserRole::Lecturer->value)
            && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            && $user->lecturer !== null;
    }

    #[Unexposed]
    public function getLayout(): string
    {
        return $this->usesLecturerPortal() ? 'filament.student.home-layout' : parent::getLayout();
    }

    #[Unexposed]
    public function getView(): string
    {
        if (! $this->usesLecturerPortal()) {
            return parent::getView();
        }

        return 'filament.academic.pages.lecturer-services';
    }

    protected function getViewData(): array
    {
        $data = parent::getViewData();
        if (! $this->usesLecturerPortal()) {
            return $data;
        }

        return $data + ['links' => \App\Filament\Academic\LecturerServices::links()];
    }
}
