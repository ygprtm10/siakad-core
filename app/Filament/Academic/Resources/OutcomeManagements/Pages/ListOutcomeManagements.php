<?php

namespace App\Filament\Academic\Resources\OutcomeManagements\Pages;

use App\Filament\Academic\Resources\OutcomeManagements\OutcomeManagementResource;
use App\Models\Academic\StudyProgramCurriculum;
use App\Services\Academic\StudyProgramCurriculumService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Js;
use Illuminate\Validation\Rules\Unique;

/**
 * Manajemen Capaian list page under Perkuliahan > Manajemen Kurikulum with native Filament 5
 * "+ Tambah" modal ("Tambah Kurikulum Program Studi") and "Cetak Laporan" opening A4 rep-printoutobe
 * in a new tab for checked rows.
 */
class ListOutcomeManagements extends ListRecords
{
    protected static string $resource = OutcomeManagementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.outcome_management.list_title');
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('printReportHeader')
                ->label(__('academic.curriculum_management.outcome_management.actions.print_report'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->action(function (): void {
                    $selectedIds = $this->getSelectedTableRecords()->modelKeys();

                    if ($selectedIds === []) {
                        Notification::make()
                            ->warning()
                            ->title(__('academic.curriculum_management.outcome_management.notifications.select_at_least_one'))
                            ->send();

                        return;
                    }

                    $url = route('academic.outcomes.report.print', [
                        'ids' => implode(',', $selectedIds),
                    ]);

                    $this->js('window.open('.Js::from($url).', "_blank", "noopener")');
                    $this->deselectAllTableRecords();
                }),

            Action::make('createCurriculum')
                ->label(__('academic.curriculum_management.outcome_management.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => OutcomeManagementResource::canManageOutcomes())
                ->modalHeading(__('academic.curriculum_management.study_program_curricula.modals.create.heading'))
                ->modalCancelActionLabel(__('academic.curriculum_management.study_program_curricula.modals.create.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('gray')->outlined())
                ->modalSubmitActionLabel(__('academic.curriculum_management.study_program_curricula.modals.create.submit'))
                ->modalSubmitAction(static fn (Action $action): Action => $action
                    ->color('info')
                    ->icon(Heroicon::OutlinedArrowRight)
                    ->iconPosition(IconPosition::After))
                ->schema([
                    Select::make('study_program_id')
                        ->label(__('academic.curriculum_management.study_program_curricula.fields.study_program'))
                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getStudyProgramOptions())
                        ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.select_study_program'))
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->live()
                        ->required(),
                    Select::make('curriculum_year')
                        ->label(__('academic.curriculum_management.study_program_curricula.fields.curriculum_year'))
                        ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                        ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.select_curriculum_year'))
                        ->searchable()
                        ->native(false)
                        ->disabled(static fn (Get $get): bool => blank($get('study_program_id')))
                        ->required()
                        ->unique(
                            table: StudyProgramCurriculum::class,
                            column: 'curriculum_year',
                            modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                                ->where('study_program_id', (int) ($get('study_program_id') ?: 0)),
                        )
                        ->validationMessages([
                            'unique' => __('academic.curriculum_management.study_program_curricula.validation.curriculum_already_exists'),
                        ]),
                ])
                ->action(function (array $data, StudyProgramCurriculumService $service): void {
                    $curriculum = $service->createCurriculum(
                        studyProgramId: (int) $data['study_program_id'],
                        curriculumYear: (string) $data['curriculum_year'],
                    );

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.study_program_curricula.notifications.created'))
                        ->send();

                    $this->redirect(
                        OutcomeManagementResource::getUrl('graduate-profiles', ['record' => $curriculum]),
                    );
                }),
        ];
    }
}
