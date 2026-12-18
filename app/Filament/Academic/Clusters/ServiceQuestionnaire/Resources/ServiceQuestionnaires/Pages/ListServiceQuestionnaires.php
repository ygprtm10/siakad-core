<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\ServiceQuestionnaireResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Setting > Kuesioner Layanan > Daftar Kuesioner Layanan (list-kuesionerlayanan).
 */
class ListServiceQuestionnaires extends ListRecords
{
    protected static string $resource = ServiceQuestionnaireResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.service_questionnaires.questionnaires.titles.list');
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
