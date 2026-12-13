<?php

namespace App\Filament\Spmb\Resources\BroadcastResource\Pages;

use App\Enums\AdmissionBroadcastStatus;
use App\Filament\Spmb\Resources\BroadcastResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Create page for a new SPMB Broadcast campaign, redirecting directly to ViewBroadcast
 * so administrators can immediately pick recipients and dispatch messages.
 */
class CreateBroadcast extends CreateRecord
{
    protected static string $resource = BroadcastResource::class;

    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back_to_list')
                ->label(__('spmb.broadcasts.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(static fn (): string => static::getResource()::getUrl('index')),
            Action::make('save_broadcast')
                ->label(__('spmb.broadcasts.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('primary')
                ->action('create'),
        ];
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label(__('spmb.broadcasts.actions.save'));
    }

    /**
     * Populate default workflow state and creator ownership before persisting the broadcast.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = AdmissionBroadcastStatus::InProgress;
        $data['total_recipients'] = 0;
        $data['sent_count'] = 0;
        $data['created_by'] = Auth::id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
