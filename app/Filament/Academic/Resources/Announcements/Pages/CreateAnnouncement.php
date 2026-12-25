<?php

namespace App\Filament\Academic\Resources\Announcements\Pages;

use App\Filament\Academic\Resources\Announcements\AnnouncementResource;
use App\Models\Academic\Announcement;
use App\Models\User;
use App\Services\Academic\LetterTemplateService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Create page for SIM Akademik Portal > Pengumuman (Detail Pengumuman / data-berita).
 */
class CreateAnnouncement extends CreateRecord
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
                ->action('create'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Map unit_key into unit_type/unit_id and populate default author and publication timestamp.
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
                'data.unit_key' => __('academic.announcements.validation.invalid_unit'),
            ]);
        }

        $authUser = Auth::user();

        $data['unit_type'] = $unitType;
        $data['unit_id'] = $unitId;
        unset($data['unit_key']);

        if (empty($data['author_id']) && $authUser instanceof User) {
            $data['author_id'] = (int) $authUser->getKey();
        }

        if (blank($data['author_display'] ?? null) && $authUser instanceof User) {
            $data['author_display'] = Announcement::formatAuthorDisplay($authUser);
        }

        if (empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return AnnouncementResource::getUrl('view', ['record' => $this->record]);
    }
}
