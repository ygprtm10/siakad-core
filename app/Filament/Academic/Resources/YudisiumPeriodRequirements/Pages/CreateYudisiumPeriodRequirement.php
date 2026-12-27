<?php

namespace App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages;

use App\Filament\Academic\Resources\YudisiumPeriodRequirements\YudisiumPeriodRequirementResource;
use App\Services\Academic\YudisiumRequirementService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Create page for Syarat Yudisium Per Prodi (slug: list-syaratperiodeyudisium/tambah)
 * featuring native Filament 5 Table Repeater for requirement items.
 */
class CreateYudisiumPeriodRequirement extends CreateRecord
{
    protected static string $resource = YudisiumPeriodRequirementResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.period_requirements.detail_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.add');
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

            Action::make('save')
                ->label(__('yudisium.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(static fn (): bool => YudisiumPeriodRequirementResource::canCreate())
                ->action('create'),

            Action::make('cancel')
                ->label(__('yudisium.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedXMark)
                ->url(static fn (): string => YudisiumPeriodRequirementResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        unset($data['items']);

        return app(YudisiumRequirementService::class)->syncPeriodRequirementSetting($data, $items);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('yudisium.period_requirements.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return YudisiumPeriodRequirementResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
