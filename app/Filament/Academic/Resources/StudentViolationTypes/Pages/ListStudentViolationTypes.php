<?php

namespace App\Filament\Academic\Resources\StudentViolationTypes\Pages;

use App\Filament\Academic\Resources\StudentViolationTypes\StudentViolationTypeResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Kemahasiswaan > Pelanggaran > Jenis Pelanggaran
 * (slug: ms-jenispelanggaran).
 */
class ListStudentViolationTypes extends ListRecords
{
    protected static string $resource = StudentViolationTypeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_violation.types.heading');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('student_violation.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => StudentViolationTypeResource::canCreate())
                ->modalHeading(__('student_violation.types.modals.create_heading'))
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('student_violation.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('student_violation.actions.cancel'))
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $data['name'] = trim((string) ($data['name'] ?? ''));

                    return $data;
                })
                ->successNotificationTitle(__('student_violation.types.notifications.created')),
        ];
    }
}
