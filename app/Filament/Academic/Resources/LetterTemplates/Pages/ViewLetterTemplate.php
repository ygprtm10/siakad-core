<?php

namespace App\Filament\Academic\Resources\LetterTemplates\Pages;

use App\Filament\Academic\Resources\LetterTemplates\LetterTemplateResource;
use App\Models\Academic\LetterTemplate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Read-only detail view page for SIM Akademik Setting > Setting Persuratan (Data Template Surat),
 * combining Setting Template Surat (infolist + Preview) and Setting Penomoran Surat relation tabs.
 */
class ViewLetterTemplate extends ViewRecord
{
    protected static string $resource = LetterTemplateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.letter_templates.titles.detail');
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return __('academic.letter_templates.tabs.template_setting');
    }

    public function getContentTabIcon(): string|BackedEnum|null
    {
        return Heroicon::OutlinedDocumentText;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.letter_templates.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LetterTemplateResource::getUrl('index')),
            Action::make('edit')
                ->label(__('academic.letter_templates.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => LetterTemplateResource::canEdit($this->record))
                ->url(fn (): string => LetterTemplateResource::getUrl('edit', ['record' => $this->record])),
            Action::make('delete')
                ->label(__('academic.letter_templates.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->visible(fn (): bool => LetterTemplateResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var LetterTemplate $record */
                    $record = $this->record;

                    if (LetterTemplateResource::handleSingleDelete($record)) {
                        $this->redirect(LetterTemplateResource::getUrl('index'));
                    }
                }),
            LetterTemplateResource::makeGuideAction(),
        ];
    }
}
