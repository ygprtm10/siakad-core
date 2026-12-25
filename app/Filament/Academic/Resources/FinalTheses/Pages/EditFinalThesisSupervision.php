<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisSupervision;
use App\Services\Academic\FinalThesisService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Edit Supervision page ({record}/bimbingan/{supervision}/edit)
 * inside FinalThesisResource, keeping Bimbingan highlighted in sub-navigation.
 *
 * @property-read Schema $form
 */
class EditFinalThesisSupervision extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected string $view = 'filament.academic.pages.final-theses.form-final-thesis-supervision';

    public int $supervisionId = 0;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.supervisions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.supervisions.form_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.supervisions.breadcrumbs.edit');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canEdit($record);
    }

    public function mount(int|string $record, int|string $supervision): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $model = $this->resolveSupervisionRecord($supervision);
        $this->supervisionId = (int) $model->getKey();

        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);

        $links = array_values(array_filter((array) ($model->supporting_links ?? []), 'is_string'));
        if ($links === []) {
            $links = [''];
        }

        $attachments = [];
        foreach ((array) ($model->supporting_attachments ?? []) as $path) {
            if (is_string($path) && trim($path) !== '') {
                $attachments[] = ['file' => trim($path)];
            }
        }
        if ($attachments === []) {
            $attachments = [['file' => null]];
        }

        $this->form->fill([
            'supervision_number' => (int) $model->supervision_number,
            'employee_id' => $model->employee_id !== null ? (int) $model->employee_id : null,
            'supervision_date' => $model->supervision_date?->toDateString() ?? now()->toDateString(),
            'stage_name' => (string) $model->stage_name,
            'topic' => (string) $model->topic,
            'description' => $model->description,
            'is_approved' => (bool) $model->is_approved,
            'supporting_links' => $links,
            'supporting_attachments' => $attachments,
        ]);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof FinalThesis && FinalThesisResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $model = $this->resolveSupervisionRecord($this->supervisionId);
        app(FinalThesisService::class)->saveSupervision($thesis, $state, $model);

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.supervisions.notifications.updated'))
            ->send();

        $this->redirect(FinalThesisResource::getUrl('supervisions', ['record' => $this->record], panel: 'academic'));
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
                ->label(__('academic.final_theses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => FinalThesisResource::getUrl('supervisions', ['record' => $this->record], panel: 'academic')),

            Action::make('save')
                ->label(__('academic.final_theses.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $existingEmployeeId = is_numeric($this->data['employee_id'] ?? null)
            ? (int) $this->data['employee_id']
            : null;

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components(ManageFinalThesisSupervisions::buildSupervisionFormComponents($thesis, $existingEmployeeId));
    }

    private function resolveSupervisionRecord(int|string $supervision): FinalThesisSupervision
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        /** @var FinalThesisSupervision $model */
        $model = $thesis->supervisions()
            ->with('lecturer')
            ->whereKey($supervision)
            ->firstOrFail();

        return $model;
    }
}
