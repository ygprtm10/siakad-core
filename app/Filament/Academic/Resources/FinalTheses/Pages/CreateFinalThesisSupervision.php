<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\FinalThesisService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Add Supervision page ({record}/bimbingan/tambah)
 * inside FinalThesisResource, keeping Bimbingan highlighted in sub-navigation.
 *
 * @property-read Schema $form
 */
class CreateFinalThesisSupervision extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected string $view = 'filament.academic.pages.final-theses.form-final-thesis-supervision';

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
        return __('academic.final_theses.supervisions.breadcrumbs.create');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $service = app(FinalThesisService::class);
        $this->summaryViewData = $service->buildThesisSummaryHeader($thesis);

        $defaultSupervisorId = $thesis->advisors()->orderBy('sort_order')->value('employee_id');
        $stageOptions = $service->getSupervisionStageOptions($thesis);
        $requestedStage = request()->query('tahap');
        $defaultStage = is_string($requestedStage) && array_key_exists($requestedStage, $stageOptions)
            ? $requestedStage
            : (string) ($thesis->current_stage_name ?: FinalThesisService::INITIAL_STAGE_NAME);

        $this->form->fill([
            'supervision_number' => $service->nextSupervisionNumber($thesis),
            'employee_id' => $defaultSupervisorId !== null ? (int) $defaultSupervisorId : null,
            'supervision_date' => now()->toDateString(),
            'stage_name' => $defaultStage,
            'is_approved' => false,
            'supporting_links' => [''],
            'supporting_attachments' => [['file' => null]],
        ]);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof FinalThesis && FinalThesisResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        app(FinalThesisService::class)->saveSupervision($thesis, $state);

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.supervisions.notifications.created'))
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

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components(ManageFinalThesisSupervisions::buildSupervisionFormComponents($thesis));
    }
}
