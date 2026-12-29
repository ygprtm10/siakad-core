<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\Concerns\InteractsWithGraduationGroupForm;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationManagementService;
use App\Services\Academic\GraduationPeriodService;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit Kelompok Wisuda page (list-wisuda/{record}/kelompok-wisuda/{group}/edit),
 * keeping Kelompok Wisuda highlighted in the left record sub-navigation.
 */
class EditGraduationGroup extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithGraduationGroupForm;
    use InteractsWithRecord;

    protected static string $resource = GraduationPeriodResource::class;

    protected string $view = 'filament.academic.pages.graduation-periods.form-graduation-group';

    public int $groupId = 0;

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.groups.edit_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_period.groups.title');
    }

    public function getBreadcrumb(): string
    {
        return __('graduation_period.groups.edit_title');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof GraduationPeriod && GraduationPeriodResource::canEdit($record);
    }

    public function mount(int|string $record, int|string $group): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;
        $groupModel = $this->resolveGroupModel($group);
        $this->groupId = (int) $groupModel->getKey();

        $this->summaryViewData = app(GraduationPeriodService::class)->buildSummaryHeader($graduation);
        $this->eligibleCountsByProgram = app(GraduationManagementService::class)
            ->buildEligibleProgramCountsForGraduation($graduation);

        $this->form->fill([
            'name' => (string) $groupModel->name,
            'ceremony_date' => $groupModel->ceremony_date?->toDateString(),
            'venue' => (string) ($groupModel->venue ?? ''),
            'start_time' => (string) ($groupModel->start_time ?? '08:00'),
            'end_time' => (string) ($groupModel->end_time ?? '12:00'),
            'invitations_per_participant' => (int) $groupModel->invitations_per_participant,
            'seat_capacity' => (int) ($groupModel->seat_capacity ?: $groupModel->quota),
            'persons_per_invitation' => max(1, (int) $groupModel->persons_per_invitation),
        ]);

        $this->selectedStudyProgramIds = $groupModel->studyPrograms()
            ->withoutUnitScope()
            ->pluck('ref_study_programs.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $this->refreshGroupTreeAndCounters();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configureGroupForm($schema);
    }

    protected function getEditingGroup(): ?GraduationGroup
    {
        return $this->resolveGroupModel($this->groupId);
    }

    public function canManage(): bool
    {
        return $this->record instanceof GraduationPeriod
            && GraduationPeriodResource::canEdit($this->record);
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
                ->label(__('graduation_period.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => GraduationPeriodResource::getUrl('groups', ['record' => $this->record], panel: 'academic')),

            Action::make('save')
                ->label(__('graduation_period.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->canManage())
                ->action('saveGroup'),

            Action::make('cancel')
                ->label(__('graduation_period.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => GraduationPeriodResource::getUrl('view-group', [
                    'record' => $this->record,
                    'group' => $this->groupId,
                ], panel: 'academic')),

            Action::make('delete')
                ->label(__('graduation_period.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('graduation_period.modals.delete_group_heading'))
                ->modalDescription(__('graduation_period.modals.delete_group_description'))
                ->modalCancelActionLabel(__('graduation_period.actions.cancel'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

                    $groupModel = $this->resolveGroupModel($this->groupId);
                    app(GraduationManagementService::class)->deleteGraduationGroup($groupModel);

                    Notification::make()
                        ->success()
                        ->title(__('graduation_period.notifications.group_deleted'))
                        ->send();

                    $this->redirect(GraduationPeriodResource::getUrl('groups', ['record' => $this->record], panel: 'academic'));
                }),
        ];
    }

    protected function resolveGroupModel(int|string $groupId): GraduationGroup
    {
        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;

        return GraduationGroup::query()
            ->where('graduation_period_id', (int) $graduation->getKey())
            ->whereKey((int) $groupId)
            ->firstOrFail();
    }
}
