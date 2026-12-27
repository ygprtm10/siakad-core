<?php

namespace App\Filament\Academic\Resources\ShortSemesterPeriods\Pages;

use App\Filament\Academic\Resources\ShortSemesterPeriods\ShortSemesterPeriodResource;
use App\Models\Academic\ShortSemesterPeriod;
use App\Services\Academic\ShortSemesterPeriodService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit page for SIM Akademik Perkuliahan > Semester Pendek > Periode Semester Pendek
 * (list-semesterpendek/{record}/edit).
 */
class EditShortSemesterPeriod extends EditRecord
{
    protected static string $resource = ShortSemesterPeriodResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.periods.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('short_semester.periods.detail_subheading');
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
                ->url(static fn (): string => ShortSemesterPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('short_semester.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof ShortSemesterPeriod
                    && ShortSemesterPeriodResource::canEdit($this->record))
                ->action('save'),

            Action::make('cancel')
                ->label(__('short_semester.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => ShortSemesterPeriodResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var ShortSemesterPeriod $period */
        $period = $record;

        return app(ShortSemesterPeriodService::class)->savePeriod($data, $period);
    }

    protected function getRedirectUrl(): string
    {
        /** @var ShortSemesterPeriod $record */
        $record = $this->getRecord();

        return ShortSemesterPeriodResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('short_semester.periods.notifications.updated'));
    }
}
