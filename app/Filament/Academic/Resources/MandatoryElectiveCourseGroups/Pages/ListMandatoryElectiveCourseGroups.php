<?php

namespace App\Filament\Academic\Resources\MandatoryElectiveCourseGroups\Pages;

use App\Filament\Academic\Resources\MandatoryElectiveCourseGroups\MandatoryElectiveCourseGroupResource;
use App\Services\Academic\MandatoryElectiveCourseGroupService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * List page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Set Grup MK Wajib Pilihan
 * (SEVIMA set_grupmk) with 2 top filters and a modal "+ Tambah" header action.
 */
class ListMandatoryElectiveCourseGroups extends ListRecords
{
    protected static string $resource = MandatoryElectiveCourseGroupResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.mandatory_elective_groups.title');
    }

    /**
     * Resolve the currently selected Kurikulum filter value from table filter state.
     */
    private function resolveActiveCurriculumYearFilter(): ?string
    {
        $raw = $this->tableFilters['curriculum_year']['value'] ?? null;

        if (is_scalar($raw) && trim((string) $raw) !== '') {
            return trim((string) $raw);
        }

        return app(MandatoryElectiveCourseGroupService::class)->resolveDefaultCurriculumYear();
    }

    /**
     * Resolve the currently selected Grup Mata Kuliah filter value from table filter state.
     */
    private function resolveActiveCourseGroupFilter(): ?int
    {
        $raw = $this->tableFilters['course_group_id']['value'] ?? null;

        return is_numeric($raw) ? (int) $raw : null;
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createMapping')
                ->label(__('academic.curriculum_management.mandatory_elective_groups.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => MandatoryElectiveCourseGroupResource::canCreate())
                ->modalHeading(__('academic.curriculum_management.mandatory_elective_groups.modals.create_heading'))
                ->modalSubmitActionLabel(__('academic.curriculum_management.mandatory_elective_groups.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.mandatory_elective_groups.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->fillForm(fn (): array => [
                    'curriculum_year' => $this->resolveActiveCurriculumYearFilter(),
                    'course_group_id' => $this->resolveActiveCourseGroupFilter(),
                    'course_id' => null,
                ])
                ->schema(fn (): array => MandatoryElectiveCourseGroupResource::buildModalFormComponents(
                    defaultCurriculumYear: $this->resolveActiveCurriculumYearFilter(),
                    defaultCourseGroupId: $this->resolveActiveCourseGroupFilter(),
                ))
                ->action(function (array $data, MandatoryElectiveCourseGroupService $service): void {
                    abort_unless(MandatoryElectiveCourseGroupResource::canCreate(), 403);

                    try {
                        $service->createMapping($data);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        return;
                    }

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.mandatory_elective_groups.notifications.created'))
                        ->send();
                }),
        ];
    }
}
