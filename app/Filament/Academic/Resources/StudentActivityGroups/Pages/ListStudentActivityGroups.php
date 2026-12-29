<?php

namespace App\Filament\Academic\Resources\StudentActivityGroups\Pages;

use App\Filament\Academic\Resources\StudentActivityGroups\StudentActivityGroupResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Kemahasiswaan > Aktivitas > Kelompok Aktivitas
 * (slug: list-kelompokaktivitasmhs).
 */
class ListStudentActivityGroups extends ListRecords
{
    protected static string $resource = StudentActivityGroupResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.groups.heading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('student_activity.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => StudentActivityGroupResource::canCreate()),
        ];
    }
}
