<?php

namespace App\Filament\Academic\Resources\FinalThesisGradeElements\Pages;

use App\Filament\Academic\Resources\FinalThesisGradeElements\FinalThesisGradeElementResource;
use App\Models\Academic\FinalThesisGradeElement;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Modal-driven CRUD list page for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Unsur Nilai (ms-refnilaiskripsi).
 */
class ListFinalThesisGradeElements extends ManageRecords
{
    protected static string $resource = FinalThesisGradeElementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.grade_elements.title');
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
                ->label(__('academic.final_theses.grade_elements.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => FinalThesisGradeElementResource::canCreate())
                ->modalHeading(__('academic.final_theses.grade_elements.modals.create_heading'))
                ->modalWidth('md')
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $maxSort = (int) FinalThesisGradeElement::query()->max('sort_order');
                    $data['sort_order'] = $maxSort + 1;

                    return $data;
                })
                ->successNotificationTitle(__('academic.final_theses.grade_elements.notifications.created')),
        ];
    }
}
