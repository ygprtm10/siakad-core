<?php

namespace App\Filament\Academic\Resources\ShortSemesterPeriods\Pages;

use App\Filament\Academic\Resources\ShortSemesterPeriods\ShortSemesterPeriodResource;
use App\Models\Academic\ShortSemesterPeriod;
use App\Services\Academic\ShortSemesterPeriodService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Detail page for SIM Akademik Perkuliahan > Semester Pendek > Periode Semester Pendek
 * (list-semesterpendek/{record}), featuring the single-active Set Aktif action.
 */
class ViewShortSemesterPeriod extends ViewRecord
{
    protected static string $resource = ShortSemesterPeriodResource::class;

    protected string $view = 'filament.academic.pages.short-semester-periods.view-short-semester-period';

    /**
     * Logic-free detail view payload for zero-@php Blade rendering.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.periods.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('short_semester.periods.detail_subheading');
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->refreshDetailViewData();
    }

    /**
     * Register all header actions unconditionally and control visibility via ->visible(...).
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
                ->url(static fn (): string => ShortSemesterPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('delete')
                ->label(__('short_semester.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof ShortSemesterPeriod
                    && ShortSemesterPeriodResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('short_semester.periods.modals.delete.heading'))
                ->modalDescription(__('short_semester.periods.modals.delete.description'))
                ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                ->action(function (): void {
                    /** @var ShortSemesterPeriod $period */
                    $period = $this->getRecord();
                    abort_unless(ShortSemesterPeriodResource::canDelete($period), 403);

                    try {
                        app(ShortSemesterPeriodService::class)->deletePeriod($period);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message) ? $message : __('short_semester.periods.validation.cannot_delete_with_courses'))
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('short_semester.periods.notifications.deleted'))
                        ->send();

                    $this->redirect(ShortSemesterPeriodResource::getUrl('index', panel: 'academic'));
                }),

            Action::make('edit')
                ->label(__('short_semester.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof ShortSemesterPeriod
                    && ShortSemesterPeriodResource::canEdit($this->record))
                ->url(fn (): string => ShortSemesterPeriodResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('setActive')
                ->label(__('short_semester.periods.actions.set_active'))
                ->color('success')
                ->icon('heroicon-m-check')
                ->visible(fn (): bool => $this->record instanceof ShortSemesterPeriod
                    && ! $this->record->is_active
                    && ShortSemesterPeriodResource::canEdit($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedCheckCircle)
                ->modalHeading(__('short_semester.periods.modals.activate.heading'))
                ->modalDescription(__('short_semester.periods.modals.activate.description'))
                ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                ->action(function (): void {
                    /** @var ShortSemesterPeriod $period */
                    $period = $this->getRecord();
                    abort_unless(ShortSemesterPeriodResource::canEdit($period), 403);

                    $this->record = app(ShortSemesterPeriodService::class)->activatePeriod($period);
                    $this->refreshDetailViewData();

                    Notification::make()
                        ->success()
                        ->title(__('short_semester.periods.notifications.activated'))
                        ->send();
                }),
        ];
    }

    /**
     * Refresh the logic-free detail view payload from the current model record.
     */
    protected function refreshDetailViewData(): void
    {
        /** @var ShortSemesterPeriod $period */
        $period = $this->getRecord();
        $this->detailViewData = app(ShortSemesterPeriodService::class)->buildDetailViewData($period);
    }
}
