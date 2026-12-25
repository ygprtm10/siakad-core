<?php

namespace App\Filament\Academic\Resources\LetterTemplates\Pages;

use App\Filament\Academic\Resources\LetterTemplates\LetterTemplateResource;
use App\Services\Academic\LetterTemplateService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Create page for SIM Akademik Setting > Setting Persuratan (Data Template Surat).
 */
class CreateLetterTemplate extends CreateRecord
{
    protected static string $resource = LetterTemplateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.letter_templates.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.letter_templates.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LetterTemplateResource::getUrl('index')),
            Action::make('cancel')
                ->label(__('academic.letter_templates.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(static fn (): string => LetterTemplateResource::getUrl('index')),
            Action::make('save')
                ->label(__('academic.letter_templates.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('create'),
            LetterTemplateResource::makeGuideAction(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Map the composite unit_key form field into unit_type and unit_id columns before inserting.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        [$unitType, $unitId] = LetterTemplateService::parseUnitKey(
            isset($data['unit_key']) ? (string) $data['unit_key'] : null,
        );

        if ($unitType === null || $unitId === null) {
            throw ValidationException::withMessages([
                'data.unit_key' => __('academic.letter_templates.validation.invalid_unit'),
            ]);
        }

        $data['unit_type'] = $unitType;
        $data['unit_id'] = $unitId;
        unset($data['unit_key']);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return LetterTemplateResource::getUrl('view', ['record' => $this->record]);
    }
}
