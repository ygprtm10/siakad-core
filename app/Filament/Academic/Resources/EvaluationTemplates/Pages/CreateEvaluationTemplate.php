<?php

namespace App\Filament\Academic\Resources\EvaluationTemplates\Pages;

use App\Filament\Academic\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Models\Academic\EvaluationTemplate;
use App\Services\Academic\EvaluationTemplateService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Create page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Template Evaluasi
 * with transactional component validation preserving form state on error.
 */
class CreateEvaluationTemplate extends CreateRecord
{
    protected static string $resource = EvaluationTemplateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.evaluation_templates.titles.create');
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
                ->action('create'),

            Action::make('cancelHeader')
                ->label(__('academic.curriculum_management.evaluation_templates.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->url(static fn (): string => EvaluationTemplateResource::getUrl('index')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Create the template header and validate/sync all parent & sub-method components atomically.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $components = array_values(is_array($data['components'] ?? null) ? $data['components'] : []);
        unset($data['components']);

        try {
            return DB::transaction(static function () use ($data, $components): EvaluationTemplate {
                /** @var EvaluationTemplate $template */
                $template = EvaluationTemplate::query()->create($data);

                app(EvaluationTemplateService::class)->validateAndSyncComponents($template, $components);

                return $template;
            });
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title(__('academic.curriculum_management.evaluation_templates.notifications.validation_error_title'))
                ->body($exception->getMessage())
                ->send();

            throw new Halt;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('academic.curriculum_management.evaluation_templates.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return EvaluationTemplateResource::getUrl('view', ['record' => $this->record]);
    }
}
