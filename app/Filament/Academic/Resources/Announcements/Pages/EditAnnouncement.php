<?php

namespace App\Filament\Academic\Resources\Announcements\Pages;

use App\Filament\Academic\Resources\Announcements\AnnouncementResource;
use App\Services\Academic\LetterTemplateService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Edit page for SIM Akademik Portal > Pengumuman (Detail Pengumuman / data-berita).
 */
class EditAnnouncement extends EditRecord
{
    protected static string $resource = AnnouncementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.announcements.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.announcements.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => AnnouncementResource::getUrl('index')),
            Action::make('save')
                ->label(__('academic.announcements.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Populate the composite unit_key select state from persisted unit_type and unit_id columns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (filled($data['unit_type'] ?? null) && isset($data['unit_id'])) {
            $data['unit_key'] = LetterTemplateService::buildUnitKey(
                (string) $data['unit_type'],
                (int) $data['unit_id'],
            );
        }

        return $data;
    }

    /**
     * Map the composite unit_key form field back into unit_type and unit_id columns before updating.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        [$unitType, $unitId] = LetterTemplateService::parseUnitKey(
            isset($data['unit_key']) ? (string) $data['unit_key'] : null,
        );

        if ($unitType === null || $unitId === null) {
            throw ValidationException::withMessages([
                'data.unit_key' => __('academic.announcements.validation.invalid_unit'),
            ]);
        }

        $data['unit_type'] = $unitType;
        $data['unit_id'] = $unitId;
        unset($data['unit_key']);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return AnnouncementResource::getUrl('view', ['record' => $this->record]);
    }
}
