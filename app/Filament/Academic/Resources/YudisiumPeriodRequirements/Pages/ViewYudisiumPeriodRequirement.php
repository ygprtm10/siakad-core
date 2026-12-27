<?php

namespace App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages;

use App\Filament\Academic\Resources\YudisiumPeriodRequirements\YudisiumPeriodRequirementResource;
use App\Filament\Academic\Resources\YudisiumRequirements\YudisiumRequirementResource;
use App\Models\Academic\YudisiumPeriodRequirement;
use App\Services\Academic\YudisiumRequirementService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail page for Syarat Yudisium Per Prodi:
 * Data Pengaturan Periode Yudisium Per Prodi (slug: list-syaratperiodeyudisium/{record}).
 */
class ViewYudisiumPeriodRequirement extends Page
{
    use InteractsWithRecord;

    protected static string $resource = YudisiumPeriodRequirementResource::class;

    protected string $view = 'filament.academic.pages.yudisium.view-yudisium-period-requirement';

    /**
     * Logic-free ViewModel payload for read-only detail template.
     *
     * @var array<string, mixed>
     */
    public array $detail = [];

    public string $requirementsIndexUrl = '';

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.period_requirements.detail_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.detail');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var YudisiumPeriodRequirement $setting */
        $setting = $this->record;
        $this->detail = app(YudisiumRequirementService::class)->buildPeriodRequirementViewData($setting);
        $this->requirementsIndexUrl = YudisiumRequirementResource::getUrl('index', panel: 'academic');
    }

    /**
     * Register ALL header actions unconditionally.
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
                ->url(static fn (): string => YudisiumPeriodRequirementResource::getUrl('index', panel: 'academic')),

            Action::make('edit')
                ->label(__('yudisium.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof YudisiumPeriodRequirement && YudisiumPeriodRequirementResource::canEdit($this->record))
                ->url(fn (): string => YudisiumPeriodRequirementResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),
        ];
    }
}
