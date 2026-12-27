<?php

namespace App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages;

use App\Filament\Academic\Resources\YudisiumPeriodRequirements\YudisiumPeriodRequirementResource;
use App\Models\Academic\YudisiumPeriodRequirement;
use App\Models\Academic\YudisiumPeriodRequirementItem;
use App\Services\Academic\YudisiumRequirementService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit page for Syarat Yudisium Per Prodi (slug: list-syaratperiodeyudisium/{record}/edit)
 * featuring native Filament 5 Table Repeater for requirement items.
 */
class EditYudisiumPeriodRequirement extends EditRecord
{
    protected static string $resource = YudisiumPeriodRequirementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.period_requirements.detail_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.edit');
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
                ->visible(fn (): bool => $this->record instanceof YudisiumPeriodRequirement && YudisiumPeriodRequirementResource::canEdit($this->record))
                ->action('save'),

            Action::make('cancelEdit')
                ->label(__('yudisium.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedXMark)
                ->url(fn (): string => YudisiumPeriodRequirementResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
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
     * Hydrate Table Repeater rows from persisted yudisium_period_requirement_items.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var YudisiumPeriodRequirement $setting */
        $setting = $this->record;

        $data['items'] = $setting->items()
            ->get()
            ->map(static fn (YudisiumPeriodRequirementItem $item): array => [
                'yudisium_requirement_id' => (int) $item->yudisium_requirement_id,
                'requires_upload' => (bool) $item->requires_upload,
                'is_required' => (bool) $item->is_required,
            ])
            ->values()
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var YudisiumPeriodRequirement $setting */
        $setting = $record;

        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        unset($data['items']);

        return app(YudisiumRequirementService::class)->syncPeriodRequirementSetting($data, $items, $setting);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('yudisium.period_requirements.notifications.updated');
    }

    protected function getRedirectUrl(): string
    {
        return YudisiumPeriodRequirementResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
