<?php

namespace App\Filament\Academic\Resources\LetterTemplates\Pages;

use App\Filament\Academic\Resources\LetterTemplates\LetterTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Setting > Setting Persuratan (Daftar Template Surat / list-templatesurat).
 */
class ListLetterTemplates extends ListRecords
{
    protected static string $resource = LetterTemplateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.letter_templates.titles.list');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.letter_templates.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),
        ];
    }
}
