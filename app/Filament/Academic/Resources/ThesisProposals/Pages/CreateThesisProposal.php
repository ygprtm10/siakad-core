<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Proposal Tugas Akhir > Daftar Proposal
 * (/academic/list-pengajuanta/tambah).
 */
class CreateThesisProposal extends CreateRecord
{
    protected static string $resource = ThesisProposalResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.create_subheading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.thesis_proposals.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('create'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['thesis_type'] ?? null)) {
            $data['thesis_type'] = ThesisProposal::TYPE_SKRIPSI;
        }

        if (blank($data['status'] ?? null)) {
            $data['status'] = ThesisProposal::STATUS_ACTIVE;
        }

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('academic.thesis_proposals.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return ThesisProposalResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
