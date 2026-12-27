<?php

namespace App\Filament\Academic\Resources\YudisiumParticipants\Pages;

use App\Filament\Academic\Resources\YudisiumParticipants\YudisiumParticipantResource;
use App\Models\Academic\YudisiumApplication;
use App\Services\Academic\YudisiumParticipantService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail page for SIM Akademik Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta:
 * Data Yudisium — Detail Mahasiswa Peserta Yudisium (slug: list-yudisium/{record}).
 */
class ViewYudisiumParticipant extends Page
{
    use InteractsWithRecord;

    protected static string $resource = YudisiumParticipantResource::class;

    protected string $view = 'filament.academic.pages.yudisium.view-yudisium-participant';

    /**
     * @var list<array{label: string, value: string, badge: ?string, boolean: ?bool}>
     */
    public array $summaryLeft = [];

    /**
     * @var list<array{label: string, value: string, badge: ?string, boolean: ?bool}>
     */
    public array $summaryRight = [];

    /**
     * @var list<string>
     */
    public array $infoBullets = [];

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.participants.create_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.participants.create_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.detail');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var YudisiumApplication $application */
        $application = $this->record;
        $detail = app(YudisiumParticipantService::class)->buildParticipantDetailViewData($application);

        $this->summaryLeft = $detail['left'];
        $this->summaryRight = $detail['right'];

        $bullets = __('yudisium.participants.form.info_callout_bullets');
        $this->infoBullets = is_array($bullets) ? array_values($bullets) : [];
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('yudisium.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => YudisiumParticipantResource::getUrl('index', panel: 'academic')),

            Action::make('createNew')
                ->label(__('yudisium.participants.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => YudisiumParticipantResource::canCreate())
                ->url(static fn (): string => YudisiumParticipantResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('yudisium.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof YudisiumApplication && YudisiumParticipantResource::canEdit($this->record))
                ->url(fn (): string => YudisiumParticipantResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('yudisium.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof YudisiumApplication && YudisiumParticipantResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('yudisium.participants.modals.delete.heading'))
                ->modalDescription(__('yudisium.participants.modals.delete.description'))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->action(function (): void {
                    abort_unless($this->record instanceof YudisiumApplication && YudisiumParticipantResource::canDelete($this->record), 403);

                    $this->record->delete();

                    Notification::make()
                        ->success()
                        ->title(__('yudisium.participants.notifications.deleted'))
                        ->send();

                    $this->redirect(YudisiumParticipantResource::getUrl('index', panel: 'academic'));
                }),

            Action::make('history')
                ->label(__('yudisium.participants.actions.change_history'))
                ->color('warning')
                ->icon(Heroicon::OutlinedClock)
                ->visible(fn (): bool => $this->record instanceof YudisiumApplication && YudisiumParticipantResource::canView($this->record))
                ->url(fn (): string => YudisiumParticipantResource::getUrl('history', ['record' => $this->record], panel: 'academic')),
        ];
    }
}
