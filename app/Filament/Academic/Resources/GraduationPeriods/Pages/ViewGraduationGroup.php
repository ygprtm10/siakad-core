<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationManagementService;
use App\Services\Academic\GraduationPeriodService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail Kelompok Wisuda page (list-wisuda/{record}/kelompok-wisuda/{group}),
 * keeping Kelompok Wisuda highlighted in the left record sub-navigation.
 */
class ViewGraduationGroup extends Page
{
    use InteractsWithRecord;

    protected static string $resource = GraduationPeriodResource::class;

    protected string $view = 'filament.academic.pages.graduation-periods.view-graduation-group';

    public int $groupId = 0;

    /**
     * Logic-free 2-column GraduationPeriod summary strip payload.
     *
     * @var array{name: string, academic_period_name: string}
     */
    public array $summaryViewData = [
        'name' => '-',
        'academic_period_name' => '-',
    ];

    /**
     * Logic-free detail view payload for the selected GraduationGroup.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.groups.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_period.groups.title');
    }

    public function getBreadcrumb(): string
    {
        return __('graduation_period.groups.detail_title');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof GraduationPeriod && GraduationPeriodResource::canView($record);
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
        $this->detailViewData = app(GraduationManagementService::class)
            ->buildGroupDetailViewData($graduation, $groupModel);
    }

    public function canManage(): bool
    {
        return $this->record instanceof GraduationPeriod
            && GraduationPeriodResource::canEdit($this->record);
    }

    /**
     * Register all header actions unconditionally and control visibility via ->visible(...).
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

            Action::make('addNew')
                ->label(__('graduation_period.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => GraduationPeriodResource::getUrl('create-group', ['record' => $this->record], panel: 'academic')),

            Action::make('edit')
                ->label(__('graduation_period.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => GraduationPeriodResource::getUrl('edit-group', [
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
