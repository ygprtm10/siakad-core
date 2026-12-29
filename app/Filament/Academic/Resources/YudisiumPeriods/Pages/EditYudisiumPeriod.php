<?php

namespace App\Filament\Academic\Resources\YudisiumPeriods\Pages;

use App\Filament\Academic\Resources\YudisiumPeriods\Pages\Concerns\InteractsWithYudisiumPeriodForm;
use App\Filament\Academic\Resources\YudisiumPeriods\YudisiumPeriodResource;
use App\Models\Academic\YudisiumPeriod;
use App\Services\Academic\YudisiumPeriodService;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Edit page for SIM Akademik Perkuliahan > Data Yudisium > Periode Yudisium
 * (slug: ms-periodewisuda/{record}/edit, heading: Pengaturan Periode Yudisium).
 */
class EditYudisiumPeriod extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;
    use InteractsWithYudisiumPeriodForm;

    protected static string $resource = YudisiumPeriodResource::class;

    protected string $view = 'filament.academic.pages.yudisium.yudisium-period-form';

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.periods.settings_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.edit');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless($this->record instanceof YudisiumPeriod && YudisiumPeriodResource::canEdit($this->record), 403);

        /** @var YudisiumPeriod $period */
        $period = $this->record;
        $service = app(YudisiumPeriodService::class);

        $this->hasParticipants = $service->hasParticipants($period);
        $this->lockedStudyProgramIds = $this->hasParticipants
            ? $service->getLockedStudyProgramIds($period)
            : [];

        $attachedIds = $period->studyPrograms()
            ->withoutUnitScope()
            ->pluck('ref_study_programs.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $this->selectedStudyProgramIds = array_values(array_unique(array_merge(
            $attachedIds,
            $this->lockedStudyProgramIds,
        )));

        $this->form->fill([
            'ref_academic_period_id' => (int) $period->ref_academic_period_id,
            'name' => (string) $period->name,
            'status' => (string) ($period->status ?: YudisiumPeriod::STATUS_PUBLISHED),
            'registration_start_date' => $period->registration_start_date?->toDateString(),
            'registration_end_date' => $period->registration_end_date?->toDateString(),
            'auto_graduation_predicate' => (bool) $period->auto_graduation_predicate,
        ]);

        $this->refreshProgramTreeView();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configurePeriodForm($schema);
    }

    protected function getEditingPeriod(): ?YudisiumPeriod
    {
        return $this->record instanceof YudisiumPeriod ? $this->record : null;
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('yudisium.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => YudisiumPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('yudisium.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof YudisiumPeriod && YudisiumPeriodResource::canEdit($this->record))
                ->action('savePeriod'),

            Action::make('cancelEdit')
                ->label(__('yudisium.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedXMark)
                ->url(fn (): string => YudisiumPeriodResource::getUrl('view', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('yudisium.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof YudisiumPeriod && YudisiumPeriodResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('yudisium.periods.modals.delete_heading'))
                ->modalDescription(__('yudisium.periods.modals.delete_description'))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->action(function (): void {
                    if (! $this->record instanceof YudisiumPeriod) {
                        return;
                    }

                    try {
                        app(YudisiumPeriodService::class)->deletePeriod($this->record);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message)
                                ? $message
                                : __('yudisium.periods.validation.cannot_delete_with_participants'))
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('yudisium.periods.notifications.deleted'))
                        ->send();

                    $this->redirect(YudisiumPeriodResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
