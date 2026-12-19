<?php

namespace App\Filament\Academic\Resources\EvaluationTemplates\Pages;

use App\Filament\Academic\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Services\Academic\EvaluationTemplateService;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * List page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Template Evaluasi
 * featuring + Tambah Data and the 2-step Salin Template Evaluasi preview Wizard modal.
 */
class ListEvaluationTemplates extends ListRecords
{
    protected static string $resource = EvaluationTemplateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.evaluation_templates.list_title');
    }

    /**
     * Register all header actions unconditionally with dynamic visibility.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.curriculum_management.evaluation_templates.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),

            Action::make('copyTemplate')
                ->label(__('academic.curriculum_management.evaluation_templates.actions.copy_data'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('warning')
                ->visible(static fn (): bool => EvaluationTemplateResource::canManageTemplates())
                ->modalHeading(__('academic.curriculum_management.evaluation_templates.copy_modal.heading'))
                ->modalWidth('4xl')
                ->modalSubmitActionLabel(__('academic.curriculum_management.evaluation_templates.actions.copy_data'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.evaluation_templates.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                    ->nextAction(static fn (Action $action): Action => $action
                        ->label(__('academic.curriculum_management.evaluation_templates.copy_modal.preview_button'))
                        ->icon(Heroicon::OutlinedEye)
                        ->color('info')))
                ->steps([
                    Step::make(__('academic.curriculum_management.evaluation_templates.copy_modal.step_select'))
                        ->schema([
                            Callout::make(__('academic.curriculum_management.evaluation_templates.copy_modal.notice_heading'))
                                ->warning()
                                ->description(__('academic.curriculum_management.evaluation_templates.copy_modal.notice')),

                            Grid::make(['default' => 1, 'md' => 11])
                                ->schema([
                                    Select::make('source_study_program_id')
                                        ->label(__('academic.curriculum_management.evaluation_templates.copy_modal.source_study_program'))
                                        ->options(static fn (): array => app(EvaluationTemplateService::class)->getStudyProgramOptions())
                                        ->placeholder(__('academic.curriculum_management.evaluation_templates.copy_modal.placeholders.source_study_program'))
                                        ->searchable()
                                        ->preload()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_study_program_id')
                                        ->label(__('academic.curriculum_management.evaluation_templates.copy_modal.target_study_program'))
                                        ->options(static fn (): array => app(EvaluationTemplateService::class)->getStudyProgramOptions())
                                        ->placeholder(__('academic.curriculum_management.evaluation_templates.copy_modal.placeholders.target_study_program'))
                                        ->searchable()
                                        ->preload()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),
                                ]),

                            Grid::make(['default' => 1, 'md' => 11])
                                ->schema([
                                    Select::make('source_curriculum_year')
                                        ->label(__('academic.curriculum_management.evaluation_templates.copy_modal.source_curriculum_year'))
                                        ->options(static fn (): array => app(EvaluationTemplateService::class)->getCurriculumYearOptions())
                                        ->placeholder(__('academic.curriculum_management.evaluation_templates.copy_modal.placeholders.source_curriculum_year'))
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_curriculum_year')
                                        ->label(__('academic.curriculum_management.evaluation_templates.copy_modal.target_curriculum_year'))
                                        ->options(static fn (): array => app(EvaluationTemplateService::class)->getCurriculumYearOptions())
                                        ->placeholder(__('academic.curriculum_management.evaluation_templates.copy_modal.placeholders.target_curriculum_year'))
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),
                                ]),

                            Grid::make(['default' => 1, 'md' => 11])
                                ->schema([
                                    Select::make('source_course_type_id')
                                        ->label(__('academic.curriculum_management.evaluation_templates.copy_modal.source_course_type'))
                                        ->options(static fn (): array => app(EvaluationTemplateService::class)->getCourseTypeOptions())
                                        ->placeholder(__('academic.curriculum_management.evaluation_templates.copy_modal.placeholders.source_course_type'))
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 5]),

                                    SchemaView::make('filament.academic.components.copy-direction-arrow')
                                        ->columnSpan(['default' => 1, 'md' => 1]),

                                    Select::make('target_course_type_id')
                                        ->label(__('academic.curriculum_management.evaluation_templates.copy_modal.target_course_type'))
                                        ->options(static fn (): array => app(EvaluationTemplateService::class)->getCourseTypeOptions())
                                        ->placeholder(__('academic.curriculum_management.evaluation_templates.copy_modal.placeholders.target_course_type'))
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                            $sameProgram = (int) ($get('source_study_program_id') ?? 0) === (int) ($get('target_study_program_id') ?? 0);
                                            $sameYear = trim((string) ($get('source_curriculum_year') ?? '')) === trim((string) ($get('target_curriculum_year') ?? ''));
                                            $sameType = (int) ($get('source_course_type_id') ?? 0) === (int) ($value ?? 0);

                                            if ($sameProgram && $sameYear && $sameType) {
                                                $fail(__('academic.curriculum_management.evaluation_templates.validation.different_source_target'));
                                            }
                                        })
                                        ->columnSpan(['default' => 1, 'md' => 5]),
                                ]),
                        ])
                        ->afterValidation(static function (Get $get): void {
                            $sourceProgramId = (int) ($get('source_study_program_id') ?? 0);
                            $sourceYear = trim((string) ($get('source_curriculum_year') ?? ''));
                            $sourceCourseTypeId = (int) ($get('source_course_type_id') ?? 0);

                            if (! app(EvaluationTemplateService::class)->hasTemplateForScope(
                                studyProgramId: $sourceProgramId,
                                curriculumYear: $sourceYear,
                                courseTypeId: $sourceCourseTypeId,
                            )) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('academic.curriculum_management.evaluation_templates.validation.source_not_found'))
                                    ->send();

                                throw new Halt;
                            }
                        }),

                    Step::make(__('academic.curriculum_management.evaluation_templates.copy_modal.step_preview'))
                        ->schema([
                            SchemaView::make('filament.academic.components.evaluation-template-copy-preview')
                                ->viewData(static fn (Get $get): array => app(EvaluationTemplateService::class)->buildCopyPreviewData(
                                    sourceStudyProgramId: (int) ($get('source_study_program_id') ?? 0),
                                    sourceYear: (string) ($get('source_curriculum_year') ?? ''),
                                    sourceCourseTypeId: (int) ($get('source_course_type_id') ?? 0),
                                    targetStudyProgramId: (int) ($get('target_study_program_id') ?? 0),
                                    targetYear: (string) ($get('target_curriculum_year') ?? ''),
                                    targetCourseTypeId: (int) ($get('target_course_type_id') ?? 0),
                                ))
                                ->columnSpanFull(),
                        ]),
                ])
                ->action(function (array $data, EvaluationTemplateService $service): void {
                    abort_unless(EvaluationTemplateResource::canManageTemplates(), 403);

                    try {
                        $result = $service->copyTemplate(
                            sourceStudyProgramId: (int) $data['source_study_program_id'],
                            sourceYear: (string) $data['source_curriculum_year'],
                            sourceCourseTypeId: (int) $data['source_course_type_id'],
                            targetStudyProgramId: (int) $data['target_study_program_id'],
                            targetYear: (string) $data['target_curriculum_year'],
                            targetCourseTypeId: (int) $data['target_course_type_id'],
                        );
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.evaluation_templates.notifications.copied', [
                            'count' => $result['components_copied'],
                        ]))
                        ->send();
                }),
        ];
    }
}
