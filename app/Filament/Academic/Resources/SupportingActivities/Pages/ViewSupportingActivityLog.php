<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityLog;
use App\Services\Academic\SupportingActivityService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Detail Activity Log page ({record}/rincian-kegiatan/{log}),
 * keeping Rincian Kegiatan highlighted in record sub-navigation.
 */
class ViewSupportingActivityLog extends Page
{
    use InteractsWithRecord;

    protected static string $resource = SupportingActivityResource::class;

    protected string $view = 'filament.academic.pages.supporting-activities.view-log';

    public int $logId = 0;

    /**
     * @var array<string, string>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.logs.detail_title');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.logs.view_breadcrumb');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof SupportingActivity && SupportingActivityResource::canView($record);
    }

    public function canManage(): bool
    {
        return $this->record instanceof SupportingActivity
            && SupportingActivityResource::canEdit($this->record);
    }

    public function mount(int|string $record, int|string $log): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $logModel = $this->resolveLogRecord($log);
        $this->logId = (int) $logModel->getKey();

        $service = app(SupportingActivityService::class);
        $this->summaryViewData = $service->buildActivitySummaryHeader($activity);
        $this->detailViewData = $service->buildLogDetailViewData($logModel);
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('supporting_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => SupportingActivityResource::getUrl('logs', ['record' => $this->record], panel: 'academic')),

            Action::make('editLog')
                ->label(__('supporting_activity.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => SupportingActivityResource::getUrl('edit-log', [
                    'record' => $this->record,
                    'log' => $this->logId,
                ], panel: 'academic')),

            Action::make('deleteLog')
                ->label(__('supporting_activity.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('supporting_activity.logs.modals.delete_heading'))
                ->modalDescription(__('supporting_activity.logs.modals.delete_description'))
                ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

                    $this->resolveLogRecord($this->logId)->delete();

                    Notification::make()
                        ->success()
                        ->title(__('supporting_activity.logs.notifications.deleted'))
                        ->send();

                    $this->redirect(SupportingActivityResource::getUrl('logs', ['record' => $this->record], panel: 'academic'));
                }),
        ];
    }

    private function resolveLogRecord(int|string $log): SupportingActivityLog
    {
        /** @var SupportingActivity $activity */
        $activity = $this->record;

        /** @var SupportingActivityLog $model */
        $model = $activity->logs()
            ->with('supervisor')
            ->whereKey($log)
            ->firstOrFail();

        return $model;
    }
}
