<?php

namespace App\Filament\Academic\Resources\KmClasses\Pages;

use App\Filament\Academic\Resources\KmClasses\KmClassResource;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassSchedule;
use App\Services\Academic\KampusBerdampakService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit Detail Kelas page for KmClassResource.
 */
class EditKmClass extends EditRecord
{
    protected static string $resource = KmClassResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.classes.edit_heading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('kampus_berdampak.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => KmClassResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * Hydrate schedule slots 1..4 into form data before filling.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var KmClass $class */
        $class = $this->record;
        $class->loadMissing('schedules');

        $schedules = [];
        for ($slot = 1; $slot <= 4; $slot++) {
            $item = $class->schedules->firstWhere('slot_number', $slot);
            $schedules[$slot] = [
                'day_of_week' => $item instanceof KmClassSchedule ? $item->day_of_week : null,
                'start_time' => $item instanceof KmClassSchedule ? $item->start_time : null,
                'end_time' => $item instanceof KmClassSchedule ? $item->end_time : null,
                'meeting_type' => $item instanceof KmClassSchedule ? $item->meeting_type : null,
                'learning_method' => $item instanceof KmClassSchedule ? $item->learning_method : null,
                'room_id' => $item instanceof KmClassSchedule ? $item->room_id : null,
                'room_name' => $item instanceof KmClassSchedule ? $item->room_name : null,
            ];
        }

        $data['schedules'] = $schedules;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $schedules = is_array($data['schedules'] ?? null) ? $data['schedules'] : [];
        unset($data['schedules']);

        /** @var KmClass $record */
        return app(KampusBerdampakService::class)->saveClassWithSchedules($data, $schedules, $record);
    }

    protected function getRedirectUrl(): string
    {
        return KmClassResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
