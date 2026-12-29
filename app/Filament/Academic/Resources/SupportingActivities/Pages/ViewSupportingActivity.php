<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\SupportingActivity;
use App\Services\Academic\SupportingActivityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Record Sub-Navigation Tab 1 (Data Kegiatan) for SupportingActivityResource (list-kkn/{record}).
 */
class ViewSupportingActivity extends Page
{
    use InteractsWithRecord;

    protected static string $resource = SupportingActivityResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.supporting-activities.view-supporting-activity';

    /**
     * Logic-free ViewModel payload for read-only detail view.
     *
     * @var array<string, mixed>
     */
    public array $detail = [];

    public static function getNavigationLabel(): string
    {
        return __('supporting_activity.subnav.data');
    }

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('supporting_activity.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.subnav.data');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof SupportingActivity && SupportingActivityResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $this->detail = app(SupportingActivityService::class)->buildActivityViewDetailData($activity);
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
                ->url(static fn (): string => SupportingActivityResource::getUrl('index', panel: 'academic')),

            Action::make('createNew')
                ->label(__('supporting_activity.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => SupportingActivityResource::canCreate())
                ->url(static fn (): string => SupportingActivityResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('supporting_activity.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof SupportingActivity && SupportingActivityResource::canEdit($this->record))
                ->url(fn (): string => SupportingActivityResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('supporting_activity.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof SupportingActivity && SupportingActivityResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('supporting_activity.modals.delete_heading'))
                ->modalDescription(__('supporting_activity.modals.delete_description'))
                ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                ->action(function (): void {
                    if (! $this->record instanceof SupportingActivity) {
                        return;
                    }

                    app(SupportingActivityService::class)->deleteActivity($this->record);

                    Notification::make()
                        ->success()
                        ->title(__('supporting_activity.notifications.deleted'))
                        ->send();

                    $this->redirect(SupportingActivityResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
