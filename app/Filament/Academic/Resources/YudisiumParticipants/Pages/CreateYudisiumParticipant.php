<?php

namespace App\Filament\Academic\Resources\YudisiumParticipants\Pages;

use App\Filament\Academic\Resources\YudisiumParticipants\YudisiumParticipantResource;
use App\Services\Academic\YudisiumParticipantService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Create page for SIM Akademik Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta:
 * Data Yudisium — Detail Mahasiswa Peserta Yudisium (slug: list-yudisium/tambah).
 */
class CreateYudisiumParticipant extends CreateRecord
{
    protected static string $resource = YudisiumParticipantResource::class;

    protected static bool $canCreateAnother = false;

    private bool $didAutoGraduate = false;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.participants.create_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.participants.create_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.add');
    }

    /**
     * Register ALL header actions unconditionally:
     * - Kembali ke Daftar (gray + heroicon-o-arrow-uturn-left per locked PRD rule #2)
     * - Green Simpan submitting the native CreateRecord form
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('yudisium.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => YudisiumParticipantResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('yudisium.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(static fn (): bool => YudisiumParticipantResource::canCreate())
                ->action('create'),

            Action::make('history')
                ->label(__('yudisium.participants.actions.change_history'))
                ->color('warning')
                ->icon(Heroicon::OutlinedClock)
                ->visible(false),
        ];
    }

    /**
     * Hide redundant bottom form actions since the top header toolbar owns Simpan.
     *
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Persist participant via YudisiumParticipantService::createOrUpdateParticipant()
     * so upsert + auto-graduation + graduation predicate calculation run atomically.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $this->didAutoGraduate = filled($data['sk_number'] ?? null)
            && filled($data['sk_date'] ?? null)
            && filled($data['graduation_date'] ?? null);

        return app(YudisiumParticipantService::class)->createOrUpdateParticipant($data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->didAutoGraduate
            ? __('yudisium.participants.notifications.created_graduated')
            : __('yudisium.participants.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return YudisiumParticipantResource::getUrl('index', panel: 'academic');
    }
}
