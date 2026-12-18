<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireCategories\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireCategories\ServiceQuestionnaireCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Modal management page for SIM Akademik Setting > Kuesioner Layanan > Kategori Kuesioner Layanan.
 */
class ManageServiceQuestionnaireCategories extends ManageRecords
{
    protected static string $resource = ServiceQuestionnaireCategoryResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.service_questionnaires.categories.title');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.service_questionnaires.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),
        ];
    }
}
