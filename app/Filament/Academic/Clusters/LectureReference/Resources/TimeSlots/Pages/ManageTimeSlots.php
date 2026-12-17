<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\TimeSlots\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\TimeSlots\TimeSlotResource;
use App\Models\Reference\RefTimeSlot;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tabbed modal management page for lecture time slots (Slot Waktu) organized across
 * Morning (06:00-12:00), Afternoon (12:00-18:00), and Evening (18:00-24:00) periods.
 */
class ManageTimeSlots extends ManageRecords
{
    protected static string $resource = TimeSlotResource::class;

    /**
     * Define native Filament 5 period filter tabs for time slots.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('academic.lecture_references.time_slots.tabs.all')),
            RefTimeSlot::PERIOD_MORNING => Tab::make(__('academic.lecture_references.time_slots.tabs.morning'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('time_period', RefTimeSlot::PERIOD_MORNING)),
            RefTimeSlot::PERIOD_AFTERNOON => Tab::make(__('academic.lecture_references.time_slots.tabs.afternoon'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('time_period', RefTimeSlot::PERIOD_AFTERNOON)),
            RefTimeSlot::PERIOD_EVENING => Tab::make(__('academic.lecture_references.time_slots.tabs.evening'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('time_period', RefTimeSlot::PERIOD_EVENING)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
