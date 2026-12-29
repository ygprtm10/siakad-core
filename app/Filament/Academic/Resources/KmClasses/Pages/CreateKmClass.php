<?php

namespace App\Filament\Academic\Resources\KmClasses\Pages;

use App\Filament\Academic\Resources\KmClasses\KmClassResource;
use App\Services\Academic\KampusBerdampakService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Create page for SIM Akademik Kampus Berdampak > Kelas Kuliah (list-kelaskm/tambah).
 */
class CreateKmClass extends CreateRecord
{
    protected static string $resource = KmClassResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.classes.create_heading');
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
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $schedules = is_array($data['schedules'] ?? null) ? $data['schedules'] : [];
        unset($data['schedules']);

        return app(KampusBerdampakService::class)->saveClassWithSchedules($data, $schedules);
    }

    protected function getRedirectUrl(): string
    {
        return KmClassResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
