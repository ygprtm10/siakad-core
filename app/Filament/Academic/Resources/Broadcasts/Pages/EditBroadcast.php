<?php

namespace App\Filament\Academic\Resources\Broadcasts\Pages;

use App\Filament\Academic\Resources\Broadcasts\BroadcastResource;
use App\Models\Academic\Broadcast;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for SIM Akademik Portal > Broadcast (Detail Broadcast / data-broadcast).
 */
class EditBroadcast extends EditRecord
{
    protected static string $resource = BroadcastResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.broadcasts.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.broadcasts.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => BroadcastResource::getUrl('index')),
            Action::make('save')
                ->label(__('academic.broadcasts.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Recompute dynamic recipient totals and update draft/queued status while preserving sent records.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $roles = is_array($data['recipient_roles'] ?? null)
            ? array_values($data['recipient_roles'])
            : [];
        $sendEmail = (bool) ($data['send_email'] ?? false);

        $data['recipient_roles'] = $roles !== [] ? $roles : null;
        $data['total_recipients'] = Broadcast::calculateRecipientCount($roles);
        $data['send_email'] = $sendEmail;

        if ($this->record instanceof Broadcast && $this->record->status !== Broadcast::STATUS_SENT) {
            $data['status'] = $sendEmail ? Broadcast::STATUS_QUEUED : Broadcast::STATUS_DRAFT;
        }

        return $data;
    }

    protected function getSavedNotification(): ?Notification
    {
        $record = $this->record;
        $isQueued = $record instanceof Broadcast && $record->send_email && $record->status === Broadcast::STATUS_QUEUED;

        return Notification::make()
            ->success()
            ->title(__('academic.broadcasts.notifications.updated_title'))
            ->body($isQueued
                ? __('academic.broadcasts.notifications.created_queued_body')
                : __('academic.broadcasts.notifications.updated_body'));
    }

    protected function getRedirectUrl(): string
    {
        return BroadcastResource::canView($this->record)
            ? BroadcastResource::getUrl('view', ['record' => $this->record], panel: 'academic')
            : BroadcastResource::getUrl('index', panel: 'academic');
    }
}
