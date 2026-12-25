<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Services\Academic\ThesisProposalService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Dedicated edit page for ThesisProposal (/academic/list-pengajuanta/{record}/edit)
 * featuring native Filament 5 Repeater for Dosen Pembimbing and Lihat Daftar Bimbingan modal.
 */
class EditThesisProposal extends EditRecord
{
    protected static string $resource = ThesisProposalResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var ThesisProposal $record */
        $record = $this->record;

        return __('academic.thesis_proposals.dynamic_title', [
            'type' => ThesisProposalService::thesisTypeLabel((string) $record->thesis_type),
        ]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var ThesisProposal $record */
        $record = $this->record;

        return __('academic.thesis_proposals.dynamic_subheading', [
            'type' => ThesisProposalService::thesisTypeLabel((string) $record->thesis_type),
        ]);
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
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.thesis_proposals.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancelEdit')
                ->label(__('academic.thesis_proposals.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => ThesisProposalResource::getUrl('view', ['record' => $this->record], panel: 'academic')),

            DeleteAction::make()
                ->label(__('academic.thesis_proposals.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => ThesisProposalResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalHeading(__('academic.thesis_proposals.modals.delete.heading'))
                ->modalDescription(__('academic.thesis_proposals.modals.delete.description'))
                ->successNotificationTitle(__('academic.thesis_proposals.notifications.deleted'))
                ->successRedirectUrl(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Populate the Dosen Pembimbing Repeater rows from persisted thesis_proposal_supervisors.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var ThesisProposal $record */
        $record = $this->record;
        $record->loadMissing('supervisors');

        $data['supervisors'] = $record->supervisors
            ->map(static fn (ThesisProposalSupervisor $supervisor): array => [
                'employee_id' => (int) $supervisor->employee_id,
            ])
            ->values()
            ->all();

        return $data;
    }

    /**
     * Persist proposal attributes and synchronize Dosen Pembimbing rows transactionally.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var ThesisProposal $record */
        $supervisors = is_array($data['supervisors'] ?? null) ? $data['supervisors'] : [];
        unset($data['supervisors']);

        return DB::transaction(static function () use ($record, $data, $supervisors): ThesisProposal {
            $record->update($data);
            app(ThesisProposalService::class)->syncSupervisors($record, $supervisors);

            return $record->fresh(['student.studyProgram', 'startAcademicPeriod', 'supervisors.lecturer']) ?? $record;
        });
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('academic.thesis_proposals.notifications.updated');
    }

    protected function getRedirectUrl(): string
    {
        return ThesisProposalResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
