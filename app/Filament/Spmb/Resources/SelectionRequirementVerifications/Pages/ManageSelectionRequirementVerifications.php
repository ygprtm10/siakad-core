<?php

namespace App\Filament\Spmb\Resources\SelectionRequirementVerifications\Pages;

use App\Filament\Spmb\Resources\SelectionRequirementVerifications\SelectionRequirementVerificationResource;
use App\Models\Admission\Applicant;
use App\Services\Admission\SelectionRequirementScoringService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Management page for Syarat Seleksi (list_syaratseleksi) providing
 * Generate Nilai and Batal Nilai confirmation actions for filtered applicants.
 */
class ManageSelectionRequirementVerifications extends ManageRecords
{
    protected static string $resource = SelectionRequirementVerificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateScore')
                ->label(__('spmb.selection.requirements.actions.generate_score'))
                ->icon(Heroicon::OutlinedCalculator)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(__('spmb.selection.requirements.confirm.generate_heading'))
                ->modalDescription(__('spmb.selection.requirements.confirm.generate_description'))
                ->action(function (): void {
                    $applicants = $this->resolveFilteredApplicants();

                    if ($applicants->isEmpty()) {
                        Notification::make()
                            ->title(__('spmb.selection.requirements.notifications.empty_target'))
                            ->warning()
                            ->send();

                        return;
                    }

                    $result = app(SelectionRequirementScoringService::class)->generateScoresForApplicants($applicants);

                    Notification::make()
                        ->title(__('spmb.selection.requirements.notifications.generated', [
                            'processed' => $result['processed'],
                            'passed' => $result['passed'],
                            'failed' => $result['failed'],
                        ]))
                        ->success()
                        ->send();
                }),
            Action::make('cancelScore')
                ->label(__('spmb.selection.requirements.actions.cancel_score'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('danger')
                ->outlined()
                ->requiresConfirmation()
                ->modalHeading(__('spmb.selection.requirements.confirm.cancel_heading'))
                ->modalDescription(__('spmb.selection.requirements.confirm.cancel_description'))
                ->action(function (): void {
                    $applicants = $this->resolveFilteredApplicants();

                    if ($applicants->isEmpty()) {
                        Notification::make()
                            ->title(__('spmb.selection.requirements.notifications.empty_target'))
                            ->warning()
                            ->send();

                        return;
                    }

                    $count = app(SelectionRequirementScoringService::class)->cancelScoresForApplicants($applicants);

                    Notification::make()
                        ->title(__('spmb.selection.requirements.notifications.cancelled', [
                            'count' => $count,
                        ]))
                        ->warning()
                        ->send();
                }),
        ];
    }

    /**
     * Resolve distinct Applicant models represented in the currently filtered table query.
     *
     * @return Collection<int, Applicant>
     */
    private function resolveFilteredApplicants(): Collection
    {
        $applicantIds = $this->getFilteredTableQuery()
            ->reorder()
            ->distinct()
            ->pluck('admission_applicant_id')
            ->filter()
            ->values()
            ->all();

        if ($applicantIds === []) {
            return collect();
        }

        return Applicant::query()->whereIn('id', $applicantIds)->get();
    }
}
