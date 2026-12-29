<?php

namespace App\Filament\Academic\Resources\ShortSemesterPeriods\Pages;

use App\Filament\Academic\Resources\ShortSemesterPeriods\ShortSemesterPeriodResource;
use App\Models\Academic\ShortSemesterPeriod;
use App\Services\Academic\ShortSemesterPeriodService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Create page for SIM Akademik Perkuliahan > Semester Pendek > Periode Semester Pendek
 * (list-semesterpendek/tambah).
 */
class CreateShortSemesterPeriod extends CreateRecord
{
    protected static string $resource = ShortSemesterPeriodResource::class;

    protected static bool $canCreateAnother = false;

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
                ->visible(static fn (): bool => ShortSemesterPeriodResource::canCreate())
                ->action('create'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ShortSemesterPeriodService::class)->savePeriod($data, null);
    }

    protected function getRedirectUrl(): string
    {
        /** @var ShortSemesterPeriod $record */
        $record = $this->getRecord();

        return ShortSemesterPeriodResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('short_semester.periods.notifications.created'));
    }
}
