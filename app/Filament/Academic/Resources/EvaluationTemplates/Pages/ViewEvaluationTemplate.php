<?php

namespace App\Filament\Academic\Resources\EvaluationTemplates\Pages;

use App\Filament\Academic\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Models\Academic\EvaluationTemplate;
use App\Services\Academic\EvaluationTemplateService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only Detail Template Evaluasi page displaying metadata summary, Komponen Evaluasi
 * hierarchy (1, 1.1, ...), and auto-aggregated 6-category PDDIKTI Pelaporan Metode Evaluasi.
 */
class ViewEvaluationTemplate extends ViewRecord
{
    protected static string $resource = EvaluationTemplateResource::class;

    protected string $view = 'filament.academic.pages.evaluation-templates.view-evaluation-template';

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.evaluation_templates.titles.view');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.evaluation_templates.titles.view');
    }

    protected function resolveRecord(int|string $key): Model
    {
        $record = parent::resolveRecord($key);

        if ($record instanceof EvaluationTemplate) {
            $record->loadMissing([
                'studyProgram',
                'courseType',
                'topLevelComponents.gradeElement',
                'topLevelComponents.children.gradeElement',
            ]);
        }

        return $record;
    }

    /**
     * Prepare logic-free top metadata summary strip data for Blade rendering.
     *
     * @return array{
     *     labels: array{curriculum_year: string, study_program: string, course_type: string},
     *     summary: array{curriculum_year: string, study_program: string, course_type: string}
     * }
     */
    public function getSummaryStripData(): array
    {
        /** @var EvaluationTemplate $template */
        $template = $this->record;

        return app(EvaluationTemplateService::class)->buildSummaryStripData($template);
    }

    /**
     * Prepare logic-free View Mode data for Section 1 (Komponen Evaluasi).
     *
     * @return array<string, mixed>
     */
    public function getComponentViewData(): array
    {
        /** @var EvaluationTemplate $template */
        $template = $this->record;

        return app(EvaluationTemplateService::class)->formatComponentsForView($template);
    }

    /**
     * Prepare logic-free View Mode data for Section 2 (Pelaporan Metode Evaluasi).
     *
     * @return list<array<string, mixed>>
     */
    public function getReportSummaryRows(): array
    {
        /** @var EvaluationTemplate $template */
        $template = $this->record;

        return app(EvaluationTemplateService::class)->buildReportSummary($template);
    }

    /**
     * Register all header actions unconditionally with dynamic visibility.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.evaluation_templates.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => EvaluationTemplateResource::getUrl('index')),

            Action::make('createNew')
                ->label(__('academic.curriculum_management.evaluation_templates.actions.add_short'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => EvaluationTemplateResource::canCreate())
                ->url(static fn (): string => EvaluationTemplateResource::getUrl('create')),

            EditAction::make()
                ->label(__('academic.curriculum_management.evaluation_templates.actions.edit_data'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning'),

            DeleteAction::make()
                ->label(__('academic.curriculum_management.evaluation_templates.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->successRedirectUrl(static fn (): string => EvaluationTemplateResource::getUrl('index')),
        ];
    }
}
