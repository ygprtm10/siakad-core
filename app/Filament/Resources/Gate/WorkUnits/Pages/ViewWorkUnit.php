<?php

namespace App\Filament\Resources\Gate\WorkUnits\Pages;

use App\Filament\Resources\Gate\WorkUnits\WorkUnitResource;
use App\Models\Reference\RefWorkUnit;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Read-only detail view for a single institutional work unit (Detail Unit Kerja).
 */
class ViewWorkUnit extends ViewRecord
{
    protected static string $resource = WorkUnitResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('gate.work_units.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('searchWorkUnit')
                ->label(__('gate.work_units.actions.search'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->color('info')
                ->modalHeading(__('gate.work_units.actions.search'))
                ->modalSubmitActionLabel(__('gate.work_units.actions.search_submit'))
                ->schema([
                    Select::make('work_unit_id')
                        ->label(__('gate.work_units.label'))
                        ->placeholder(__('gate.work_units.actions.search_placeholder'))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->options(static fn (): array => RefWorkUnit::query()
                            ->orderBy('sort_order')
                            ->orderBy('id')
                            ->get()
                            ->mapWithKeys(static fn (RefWorkUnit $unit): array => [
                                $unit->getKey() => sprintf('%s — %s', $unit->code, $unit->name),
                            ])
                            ->all()),
                ])
                ->action(function (array $data): void {
                    $this->redirect(WorkUnitResource::getUrl('view', ['record' => $data['work_unit_id']]));
                }),
            Action::make('backToList')
                ->label(__('gate.work_units.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(WorkUnitResource::getUrl('index')),
        ];
    }
}
