<?php

namespace App\Filament\Academic\Resources\ShortSemesterConfigs\Pages;

use App\Filament\Academic\Resources\ShortSemesterConfigs\ShortSemesterConfigResource;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\ShortSemesterConfigService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail page for SIM Akademik Perkuliahan > Semester Pendek > Konfigurasi Semester Pendek
 * (list-settingsemesterpendek/{record}).
 */
class ViewShortSemesterConfig extends ViewRecord
{
    protected static string $resource = ShortSemesterConfigResource::class;

    protected string $view = 'filament.academic.pages.short-semester-configs.view-short-semester-config';

    /**
     * Logic-free detail view payload for zero-@php Blade rendering.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('short_semester.detail_subheading');
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var StudyProgram $program */
        $program = $this->getRecord();
        $this->detailViewData = app(ShortSemesterConfigService::class)->buildDetailViewData($program);
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('short_semester.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => ShortSemesterConfigResource::getUrl('index', panel: 'academic')),

            Action::make('edit')
                ->label(__('short_semester.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof StudyProgram && ShortSemesterConfigResource::canEdit($this->record))
                ->url(fn (): string => ShortSemesterConfigResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),
        ];
    }
}
