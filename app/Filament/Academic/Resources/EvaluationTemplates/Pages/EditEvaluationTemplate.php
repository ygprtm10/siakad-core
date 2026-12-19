<?php

namespace App\Filament\Academic\Resources\EvaluationTemplates\Pages;

use App\Filament\Academic\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Models\Academic\EvaluationTemplate;
use App\Services\Academic\EvaluationTemplateService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Edit page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Template Evaluasi
 * keeping header metadata read-only and validating nested component weights atomically.
 */
class EditEvaluationTemplate extends EditRecord
{
    protected static string $resource = EvaluationTemplateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.evaluation_templates.titles.edit');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.evaluation_templates.actions.edit_data');
    }

    protected function resolveRecord(int|string $key): Model
    {
        $record = parent::resolveRecord($key);

        if ($record instanceof EvaluationTemplate) {
            $record->loadMissing([
                'studyProgram',
                'courseType',
                'topLevelComponents.children',
            ]);
        }

        return $record;
    }

    /**
     * Register header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveHeader')
                ->label(__('academic.curriculum_management.evaluation_templates.actions.save_data'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancelHeader')
                ->label(__('academic.curriculum_management.evaluation_templates.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->url(fn (): string => EvaluationTemplateResource::getUrl('view', ['record' => $this->record])),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Hydrate the nested Komponen Evaluasi Repeater state from persisted components.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var EvaluationTemplate $template */
        $template = $this->record;

        $data['components'] = app(EvaluationTemplateService::class)->buildComponentsFormState($template);

        return $data;
    }

    /**
     * Keep template scope immutable on Edit and validate/sync components atomically.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var EvaluationTemplate $template */
        $template = $record;
        $components = array_values(is_array($data['components'] ?? null) ? $data['components'] : []);

        try {
            app(EvaluationTemplateService::class)->validateAndSyncComponents($template, $components);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title(__('academic.curriculum_management.evaluation_templates.notifications.validation_error_title'))
                ->body($exception->getMessage())
                ->send();

            throw new Halt;
        }

        return $template->refresh();
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('academic.curriculum_management.evaluation_templates.notifications.saved');
    }

    protected function getRedirectUrl(): string
    {
        return EvaluationTemplateResource::getUrl('view', ['record' => $this->record]);
    }
}
