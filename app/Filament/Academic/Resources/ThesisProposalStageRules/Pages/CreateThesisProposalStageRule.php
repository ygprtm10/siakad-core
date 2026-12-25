<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules\Pages;

use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use App\Models\Academic\ThesisProposal;
use App\Services\Academic\ThesisProposalService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Proposal Tugas Akhir >
 * Aturan Tahap dan Syarat Ujian Proposal (/academic/ms-syaratajuta/tambah).
 */
class CreateThesisProposalStageRule extends CreateRecord
{
    protected static string $resource = ThesisProposalStageRuleResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.stage_rules.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.stage_rules.detail_subheading');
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
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalStageRuleResource::getUrl('index', panel: 'academic')),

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
        $unitKey = (string) ($data['unit_key'] ?? '');
        $data['unit_label'] = app(ThesisProposalService::class)->resolveUnitLabel($unitKey);

        if (blank($data['thesis_type'] ?? null)) {
            $data['thesis_type'] = ThesisProposal::TYPE_SKRIPSI;
        }

        $data['stage_count'] = 0;
        $data['description'] = __('academic.thesis_proposals.stage_rules.stage_count_description', ['count' => 0]);

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('academic.thesis_proposals.stage_rules.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return ThesisProposalStageRuleResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
