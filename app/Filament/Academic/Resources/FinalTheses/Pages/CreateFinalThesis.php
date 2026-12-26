<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\FinalThesisSettingsService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Data Tugas Akhir > Daftar Tugas Akhir
 * (/academic/list-ta/tambah).
 */
class CreateFinalThesis extends CreateRecord
{
    protected static string $resource = FinalThesisResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.create_subheading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.final_theses.actions.save'))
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
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['thesis_type'] = FinalThesis::TYPE_SKRIPSI;
        $settings = app(FinalThesisSettingsService::class);
        $data['stage_snapshots'] = $settings->read()['published'];
        $data['current_stage_name'] = $data['stage_snapshots'][0]['name'];
        $data['exam_requirements'] = $settings->checklist($data['stage_snapshots']);

        if (blank($data['status'] ?? null)) {
            $data['status'] = FinalThesis::STATUS_ACTIVE;
        }

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('academic.final_theses.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return FinalThesisResource::getUrl('index', panel: 'academic');
    }
}
