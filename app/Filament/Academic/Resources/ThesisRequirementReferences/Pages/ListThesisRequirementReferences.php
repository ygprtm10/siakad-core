<?php

namespace App\Filament\Academic\Resources\ThesisRequirementReferences\Pages;

use App\Filament\Academic\Resources\ThesisRequirementReferences\ThesisRequirementReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Modal-driven CRUD list page for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Referensi Syarat TA/Proposal (ms-refsyaratskripsi).
 *
 * Strictly exposes ONLY + Tambah in the header (no Set Aktif / Set Nonaktif buttons).
 */
class ListThesisRequirementReferences extends ManageRecords
{
    protected static string $resource = ThesisRequirementReferenceResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.requirement_references.title');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible().
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.final_theses.requirement_references.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisRequirementReferenceResource::canCreate())
                ->modalHeading(__('academic.final_theses.requirement_references.modals.create_heading'))
                ->modalWidth('md')
                ->createAnother(false)
                ->successNotificationTitle(__('academic.final_theses.requirement_references.notifications.created')),
        ];
    }
}
