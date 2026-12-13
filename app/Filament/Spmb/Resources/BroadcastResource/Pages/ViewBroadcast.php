<?php

namespace App\Filament\Spmb\Resources\BroadcastResource\Pages;

use App\Enums\AdmissionBroadcastStatus;
use App\Enums\BroadcastDeliveryStatus;
use App\Enums\BroadcastRecipientType;
use App\Filament\Spmb\Resources\BroadcastResource;
use App\Models\Admission\AdmissionBroadcast;
use App\Models\Admission\AdmissionBroadcastRecipient;
use App\Models\Admission\AdmissionTrack;
use App\Services\Admission\AdmissionBroadcastService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;

/**
 * SEVIMA-exact 2-column ViewBroadcast page for filtering and attaching applicants or
 * prospective leads on the left and inspecting/dispatching the broadcast on the right.
 *
 * @property AdmissionBroadcast $record
 */
class ViewBroadcast extends ViewRecord
{
    protected static string $resource = BroadcastResource::class;

    protected string $view = 'filament.spmb.pages.view-broadcast';

    public string $recipientType = 'applicant';

    public string $selectedTrackId = '';

    public string $selectedStatus = '';

    public string $search = '';

    /**
     * @var array<int, string|int>
     */
    public array $selectedCandidateIds = [];

    public bool $selectAll = false;

    public function getTitle(): string|Htmlable
    {
        return __('spmb.broadcasts.view.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->record->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back_to_list')
                ->label(__('spmb.broadcasts.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(static fn (): string => static::getResource()::getUrl('index')),
            DeleteAction::make(),
        ];
    }

    /**
     * Reset contextual status filter and checkbox selections when switching between Applicants and Interests.
     */
    public function updatedRecipientType(): void
    {
        if (! in_array($this->recipientType, [BroadcastRecipientType::Applicant->value, BroadcastRecipientType::Interest->value], true)) {
            $this->recipientType = BroadcastRecipientType::Applicant->value;
        }

        $this->selectedStatus = '';
        $this->selectedCandidateIds = [];
        $this->selectAll = false;
        $this->clearComputedCache();
    }

    public function updatedSelectedTrackId(): void
    {
        $this->selectedCandidateIds = [];
        $this->selectAll = false;
        $this->clearComputedCache();
    }

    public function updatedSelectedStatus(): void
    {
        $this->selectedCandidateIds = [];
        $this->selectAll = false;
        $this->clearComputedCache();
    }

    public function updatedSearch(): void
    {
        $this->selectedCandidateIds = [];
        $this->selectAll = false;
        $this->clearComputedCache();
    }

    /**
     * Toggle selection of all currently visible search results.
     */
    public function updatedSelectAll(bool $value): void
    {
        if (! $value) {
            $this->selectedCandidateIds = [];

            return;
        }

        $this->selectedCandidateIds = array_map(
            static fn (array $row): string => (string) $row['id'],
            $this->candidateRows,
        );
    }

    /**
     * Keep the Select All checkbox synchronized with individual candidate selections.
     */
    public function updatedSelectedCandidateIds(): void
    {
        $visibleIds = array_map(
            static fn (array $row): string => (string) $row['id'],
            $this->candidateRows,
        );

        if ($visibleIds === []) {
            $this->selectAll = false;

            return;
        }

        $selectedLookup = array_map(static fn (mixed $id): string => (string) $id, $this->selectedCandidateIds);
        $this->selectAll = array_diff($visibleIds, $selectedLookup) === [];
    }

    /**
     * Add all checked candidates into admission_broadcast_recipients without duplicates.
     */
    public function addSelectedRecipients(): void
    {
        if ($this->selectedCandidateIds === []) {
            Notification::make()
                ->title(__('spmb.broadcasts.notifications.select_recipients_first'))
                ->warning()
                ->send();

            return;
        }

        $result = app(AdmissionBroadcastService::class)->addRecipients(
            broadcast: $this->record,
            recipientType: $this->recipientType,
            recipientIds: $this->selectedCandidateIds,
        );

        $this->record->refresh();
        $this->selectedCandidateIds = [];
        $this->selectAll = false;
        $this->clearComputedCache();

        if ($result['added'] > 0) {
            Notification::make()
                ->title(__('spmb.broadcasts.notifications.recipients_added', [
                    'added' => $result['added'],
                    'skipped' => $result['skipped'],
                ]))
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('spmb.broadcasts.notifications.recipients_already_added'))
            ->info()
            ->send();
    }

    /**
     * Remove a pending recipient row directly from the View Recipients modal.
     */
    public function removeRecipient(int $recipientRecordId): void
    {
        $removed = app(AdmissionBroadcastService::class)->removePendingRecipient(
            broadcast: $this->record,
            recipientRecordId: $recipientRecordId,
        );

        $this->record->refresh();
        $this->clearComputedCache();

        if ($removed) {
            Notification::make()
                ->title(__('spmb.broadcasts.notifications.recipient_removed'))
                ->success()
                ->send();
        }
    }

    /**
     * Native Filament modal action displaying all attached recipients with pending-removal controls.
     */
    public function viewRecipientsAction(): Action
    {
        return Action::make('viewRecipients')
            ->label(__('spmb.broadcasts.actions.view_recipients'))
            ->icon(Heroicon::OutlinedUsers)
            ->color('gray')
            ->outlined()
            ->modalHeading(__('spmb.broadcasts.modal.heading', [
                'count' => (int) $this->record->total_recipients,
            ]))
            ->modalWidth('4xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('spmb.broadcasts.actions.close'))
            ->modalContent(fn (): View => view('filament.spmb.components.broadcast-recipients-modal', [
                'recipients' => $this->addedRecipients,
            ]));
    }

    /**
     * Native Filament action dispatching emails to pending and failed recipients.
     */
    public function sendBroadcastAction(): Action
    {
        return Action::make('sendBroadcast')
            ->label(__('spmb.broadcasts.actions.send_broadcast'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->action(function (): void {
                $this->executeDispatch(resendAll: false);
            });
    }

    /**
     * Native Filament confirmation action resending broadcast emails to all recipients.
     */
    public function resendBroadcastAction(): Action
    {
        return Action::make('resendBroadcast')
            ->label(__('spmb.broadcasts.actions.resend_broadcast'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('spmb.broadcasts.confirm_resend.heading'))
            ->modalDescription(__('spmb.broadcasts.confirm_resend.description', [
                'count' => (int) $this->record->total_recipients,
            ]))
            ->modalSubmitActionLabel(__('spmb.broadcasts.actions.resend_broadcast'))
            ->action(function (): void {
                $this->executeDispatch(resendAll: true);
            });
    }

    /**
     * Selectable recipient source types (Pendaftar / Peminat).
     *
     * @return array<string, string>
     */
    #[Computed]
    public function recipientTypeOptions(): array
    {
        return [
            BroadcastRecipientType::Applicant->value => BroadcastRecipientType::Applicant->getLabel(),
            BroadcastRecipientType::Interest->value => BroadcastRecipientType::Interest->getLabel(),
        ];
    }

    /**
     * Active registration periods (AdmissionTrack) available for recipient filtering.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function trackOptions(): array
    {
        return AdmissionTrack::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (AdmissionTrack $track): array => [
                'id' => (int) $track->getKey(),
                'label' => (string) $track->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Contextual status filter options depending on whether Pendaftar or Peminat is active.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function statusOptions(): array
    {
        if ($this->recipientType === BroadcastRecipientType::Interest->value) {
            return [
                'uncontacted' => __('spmb.broadcasts.candidate_statuses.uncontacted'),
                'contacted' => __('spmb.broadcasts.candidate_statuses.contacted'),
            ];
        }

        return [
            'form_unpaid' => __('spmb.broadcasts.candidate_statuses.form_unpaid'),
            'form_paid' => __('spmb.broadcasts.candidate_statuses.form_paid'),
            'needs_verification' => __('spmb.broadcasts.candidate_statuses.needs_verification'),
            'passed' => __('spmb.broadcasts.candidate_statuses.passed'),
            'reregistered' => __('spmb.broadcasts.candidate_statuses.reregistered'),
        ];
    }

    /**
     * Query candidate rows and total count via AdmissionBroadcastService.
     *
     * @return array{
     *     total: int,
     *     items: list<array{id: int, type: string, code: string, full_name: string, email: ?string, display_label: string}>
     * }
     */
    #[Computed]
    public function candidateSearchResult(): array
    {
        $trackId = filled($this->selectedTrackId) ? (int) $this->selectedTrackId : null;
        $statusFilter = filled($this->selectedStatus) ? $this->selectedStatus : null;

        return app(AdmissionBroadcastService::class)->searchCandidates(
            recipientType: $this->recipientType,
            trackId: $trackId,
            statusFilter: $statusFilter,
            search: $this->search,
        );
    }

    /**
     * Enriched visible candidate rows including whether each candidate is already attached.
     *
     * @return list<array{id: int, type: string, code: string, full_name: string, email: ?string, display_label: string, is_added: bool}>
     */
    #[Computed]
    public function candidateRows(): array
    {
        $existingIds = array_flip($this->existingRecipientIds);

        return array_map(
            static fn (array $item): array => [
                ...$item,
                'is_added' => isset($existingIds[$item['id']]),
            ],
            $this->candidateSearchResult['items'],
        );
    }

    /**
     * Total number of candidate records matching current filters.
     */
    #[Computed]
    public function candidateTotalCount(): int
    {
        return (int) $this->candidateSearchResult['total'];
    }

    /**
     * Recipient IDs already attached to this broadcast for the active recipient type.
     *
     * @return list<int>
     */
    #[Computed]
    public function existingRecipientIds(): array
    {
        return AdmissionBroadcastRecipient::query()
            ->where('admission_broadcast_id', $this->record->getKey())
            ->where('recipient_type', $this->recipientType)
            ->pluck('recipient_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Formatted list of all recipients attached to this broadcast for the View Recipients modal.
     *
     * @return list<array{
     *     id: int,
     *     code: string,
     *     name: string,
     *     email: string,
     *     type_label: string,
     *     status_label: string,
     *     status_color: string,
     *     sent_at_label: ?string,
     *     can_remove: bool
     * }>
     */
    #[Computed]
    public function addedRecipients(): array
    {
        return $this->record->recipients()
            ->orderByDesc('id')
            ->get()
            ->map(static fn (AdmissionBroadcastRecipient $recipient): array => [
                'id' => (int) $recipient->getKey(),
                'code' => $recipient->display_code,
                'name' => (string) $recipient->recipient_name,
                'email' => filled($recipient->recipient_email) ? (string) $recipient->recipient_email : '-',
                'type_label' => $recipient->recipient_type->getLabel(),
                'status_label' => $recipient->delivery_status->getLabel(),
                'status_color' => (string) ($recipient->delivery_status->getColor() ?? 'gray'),
                'sent_at_label' => $recipient->sent_at?->translatedFormat('d M Y H:i'),
                'can_remove' => $recipient->delivery_status === BroadcastDeliveryStatus::Pending,
            ])
            ->values()
            ->all();
    }

    /**
     * Determine whether there are pending or failed recipients waiting to be dispatched.
     */
    #[Computed]
    public function hasUnsentRecipients(): bool
    {
        return $this->record->recipients()
            ->whereIn('delivery_status', [
                BroadcastDeliveryStatus::Pending->value,
                BroadcastDeliveryStatus::Failed->value,
            ])
            ->exists();
    }

    /**
     * Determine whether this broadcast has previously dispatched emails.
     */
    #[Computed]
    public function hasSentRecipients(): bool
    {
        return (int) $this->record->sent_count > 0
            || $this->record->status === AdmissionBroadcastStatus::Completed;
    }

    /**
     * Localized status label for the current broadcast.
     */
    #[Computed]
    public function broadcastStatusLabel(): string
    {
        return $this->record->status->getLabel();
    }

    /**
     * Semantic badge color for the current broadcast status.
     */
    #[Computed]
    public function broadcastStatusColor(): string
    {
        return (string) ($this->record->status->getColor() ?? 'warning');
    }

    /**
     * Execute email dispatch via AdmissionBroadcastService and emit a Filament notification.
     */
    private function executeDispatch(bool $resendAll): void
    {
        if ((int) $this->record->total_recipients === 0) {
            Notification::make()
                ->title(__('spmb.broadcasts.notifications.no_recipients'))
                ->warning()
                ->send();

            return;
        }

        $result = app(AdmissionBroadcastService::class)->dispatch(
            broadcast: $this->record,
            resendAll: $resendAll,
        );

        $this->record->refresh();
        $this->clearComputedCache();

        if ($result['email_disabled']) {
            Notification::make()
                ->title(__('spmb.broadcasts.notifications.email_disabled_completed'))
                ->info()
                ->send();

            return;
        }

        if ($result['failed'] > 0 && $result['sent'] === 0) {
            Notification::make()
                ->title(__('spmb.broadcasts.notifications.dispatch_all_failed', [
                    'failed' => $result['failed'],
                ]))
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('spmb.broadcasts.notifications.dispatched', [
                'sent' => $result['sent'],
                'failed' => $result['failed'],
            ]))
            ->success()
            ->send();
    }

    /**
     * Clear Livewire computed property caches after filters, recipient updates, or dispatch.
     */
    private function clearComputedCache(): void
    {
        unset(
            $this->statusOptions,
            $this->candidateSearchResult,
            $this->candidateRows,
            $this->candidateTotalCount,
            $this->existingRecipientIds,
            $this->addedRecipients,
            $this->hasUnsentRecipients,
            $this->hasSentRecipients,
            $this->broadcastStatusLabel,
            $this->broadcastStatusColor,
        );
    }
}
