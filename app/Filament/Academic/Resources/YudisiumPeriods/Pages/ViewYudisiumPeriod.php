<?php

namespace App\Filament\Academic\Resources\YudisiumPeriods\Pages;

use App\Filament\Academic\Resources\YudisiumPeriods\YudisiumPeriodResource;
use App\Models\Academic\YudisiumPeriod;
use App\Services\Academic\YudisiumPeriodService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Detail page for SIM Akademik Perkuliahan > Data Yudisium > Periode Yudisium
 * (slug: ms-periodewisuda/{record}, heading: Pengaturan Periode Yudisium).
 */
class ViewYudisiumPeriod extends Page
{
    use InteractsWithRecord;

    protected static string $resource = YudisiumPeriodResource::class;

    protected string $view = 'filament.academic.pages.yudisium.view-yudisium-period';

    /**
     * Logic-free ViewModel payload for read-only detail template.
     *
     * @var array<string, mixed>
     */
    public array $detail = [];

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.periods.settings_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.detail');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var YudisiumPeriod $period */
        $period = $this->record;
        $this->detail = app(YudisiumPeriodService::class)->buildViewDetailData($period);
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible(...).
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
                ->url(static fn (): string => YudisiumPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('edit')
                ->label(__('yudisium.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof YudisiumPeriod && YudisiumPeriodResource::canEdit($this->record))
                ->url(fn (): string => YudisiumPeriodResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('yudisium.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof YudisiumPeriod && YudisiumPeriodResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('yudisium.periods.modals.delete_heading'))
                ->modalDescription(__('yudisium.periods.modals.delete_description'))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->action(function (): void {
                    if (! $this->record instanceof YudisiumPeriod) {
                        return;
                    }

                    try {
                        app(YudisiumPeriodService::class)->deletePeriod($this->record);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message)
                                ? $message
                                : __('yudisium.periods.validation.cannot_delete_with_participants'))
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('yudisium.periods.notifications.deleted'))
                        ->send();

                    $this->redirect(YudisiumPeriodResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
