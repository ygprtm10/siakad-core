<?php

namespace App\Filament\Academic\Resources\YudisiumDecrees\Pages;

use App\Filament\Academic\Resources\YudisiumDecrees\YudisiumDecreeResource;
use App\Models\Academic\YudisiumDecree;
use App\Services\Academic\YudisiumService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Detail page for SIM Akademik Perkuliahan > Data Yudisium > Penetapan Yudisium:
 * Detail SK Yudisium (slug: list-penetapanyudisium/{record}).
 *
 * Registers ALL 6 header actions unconditionally and controls visibility exclusively via ->visible(...).
 */
class ViewYudisiumDecree extends Page
{
    use InteractsWithRecord;

    protected static string $resource = YudisiumDecreeResource::class;

    protected string $view = 'filament.academic.pages.yudisium.view-yudisium-decree';

    public string $decreeStatus = YudisiumDecree::STATUS_DRAFT;

    /**
     * @var list<array{label: string, value: string, badge: ?string}>
     */
    public array $summaryLeft = [];

    /**
     * @var list<array{label: string, value: string, badge: ?string}>
     */
    public array $summaryRight = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $participantRows = [];

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.decree.view_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.decree.view_title');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();
        $this->loadDetailState();
    }

    public function canManage(): bool
    {
        return $this->record instanceof YudisiumDecree
            && YudisiumDecreeResource::canManage();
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
                ->label(__('yudisium.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => YudisiumDecreeResource::getUrl('index', panel: 'academic')),

            Action::make('create')
                ->label(__('yudisium.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => YudisiumDecreeResource::canCreate())
                ->url(static fn (): string => YudisiumDecreeResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('yudisium.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->record instanceof YudisiumDecree && YudisiumDecreeResource::canEdit($this->record))
                ->url(fn (): string => YudisiumDecreeResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('finalizeDecree')
                ->label(__('yudisium.decree.actions.finalize'))
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->visible(fn (): bool => $this->canManage()
                    && $this->record instanceof YudisiumDecree
                    && $this->record->status === YudisiumDecree::STATUS_DRAFT)
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedCheckBadge)
                ->modalIconColor('success')
                ->modalHeading(__('yudisium.decree.modals.finalize.heading'))
                ->modalDescription(__('yudisium.decree.modals.finalize.description'))
                ->modalSubmitActionLabel(__('yudisium.decree.modals.finalize.submit'))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

                    /** @var YudisiumDecree $decree */
                    $decree = $this->record;
                    $this->record = app(YudisiumService::class)->finalizeDecree($decree, Auth::id());
                    $this->loadDetailState();

                    Notification::make()
                        ->success()
                        ->title(__('yudisium.decree.notifications.finalized'))
                        ->send();
                }),

            Action::make('revertFinalization')
                ->label(__('yudisium.decree.actions.revert_finalization'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage()
                    && $this->record instanceof YudisiumDecree
                    && $this->record->status === YudisiumDecree::STATUS_FINALIZED)
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                ->modalIconColor('warning')
                ->modalHeading(__('yudisium.decree.modals.revert.heading'))
                ->modalDescription(__('yudisium.decree.modals.revert.description'))
                ->modalSubmitActionLabel(__('yudisium.decree.modals.revert.submit'))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

                    /** @var YudisiumDecree $decree */
                    $decree = $this->record;
                    $this->record = app(YudisiumService::class)->revertDecreeFinalization($decree);
                    $this->loadDetailState();

                    Notification::make()
                        ->success()
                        ->title(__('yudisium.decree.notifications.reverted'))
                        ->send();
                }),

            Action::make('deleteDecree')
                ->label(__('yudisium.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->record instanceof YudisiumDecree && YudisiumDecreeResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalIconColor('danger')
                ->modalHeading(__('yudisium.decree.modals.delete.heading'))
                ->modalDescription(__('yudisium.decree.modals.delete.description'))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->action(function (): void {
                    abort_unless(
                        $this->record instanceof YudisiumDecree && YudisiumDecreeResource::canDelete($this->record),
                        403,
                    );

                    /** @var YudisiumDecree $decree */
                    $decree = $this->record;
                    app(YudisiumService::class)->deleteDecree($decree);

                    Notification::make()
                        ->success()
                        ->title(__('yudisium.decree.notifications.deleted'))
                        ->send();

                    $this->redirect(YudisiumDecreeResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }

    /**
     * Reload detail view-model state from YudisiumService.
     */
    protected function loadDetailState(): void
    {
        /** @var YudisiumDecree $decree */
        $decree = $this->record;

        $payload = app(YudisiumService::class)->buildDecreeDetailViewData($decree);

        $this->decreeStatus = (string) $payload['status'];
        $this->summaryLeft = $payload['summary_left'];
        $this->summaryRight = $payload['summary_right'];
        $this->participantRows = $payload['participants'];
    }
}
