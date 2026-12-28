<?php

namespace App\Filament\Academic\Resources\StudentActivityRanks\Pages;

use App\Filament\Academic\Resources\StudentActivityRanks\StudentActivityRankResource;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Kemahasiswaan > Aktivitas > Peringkat Aktivitas
 * (slug: ms-peringkatmhs, heading: Peringkat).
 */
class ListStudentActivityRanks extends ListRecords
{
    protected static string $resource = StudentActivityRankResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.ranks.heading');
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
                ->label(__('student_activity.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => StudentActivityRankResource::canCreate())
                ->modalHeading(__('student_activity.ranks.modals.create_heading'))
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('student_activity.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $data['code'] = trim((string) ($data['code'] ?? ''));
                    $data['name'] = trim((string) ($data['name'] ?? ''));
                    $data['is_system_default'] = false;
                    $data['sort_order'] = app(StudentActivityService::class)->nextRankSortOrder();

                    return $data;
                })
                ->successNotificationTitle(__('student_activity.ranks.notifications.created')),
        ];
    }
}
