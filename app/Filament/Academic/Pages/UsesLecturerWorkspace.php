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

        return match (static::class) {
            BulkAttendanceBapPage::class, ClassGridGradingPage::class => 'filament.academic.pages.lecturer-workspace',
            default => 'filament.academic.pages.lecturer-services',
        };
    }

    protected function getViewData(): array
    {
        $data = parent::getViewData();
        if (! $this->usesLecturerPortal()) {
            return $data;
        }

        if (! in_array(static::class, [BulkAttendanceBapPage::class, ClassGridGradingPage::class], true)) {
            return $data + ['links' => \App\Filament\Academic\LecturerServices::links()];
        }

        $grading = $this instanceof ClassGridGradingPage;
        $class = $this->selectedClass;
        $query = $class ? ['class' => $class->id] : [];
        $links = [
            'attendance' => ['url' => BulkAttendanceBapPage::getUrl($query, panel: 'academic'), 'icon' => 'heroicon-o-clipboard-document-check'],
            'grades' => ['url' => ClassGridGradingPage::getUrl($query, panel: 'academic'), 'icon' => 'heroicon-o-chart-bar'],
        ];

        return $data + compact('grading', 'class', 'links');
    }
}
