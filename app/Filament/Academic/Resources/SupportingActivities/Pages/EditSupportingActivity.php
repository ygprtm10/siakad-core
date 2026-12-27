<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\Pages\Concerns\InteractsWithSupportingActivityForm;
use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\SupportingActivity;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for SIM Akademik Perkuliahan > Kegiatan Pendukung (list-kkn/{record}/edit).
 * Keeps Data Kegiatan highlighted in record sub-navigation.
 */
class EditSupportingActivity extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;
    use InteractsWithSupportingActivityForm;

    protected static string $resource = SupportingActivityResource::class;

    protected string $view = 'filament.academic.pages.supporting-activities.supporting-activity-form';

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.edit_title');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.actions.edit');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof SupportingActivity && SupportingActivityResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var SupportingActivity $activity */
        $activity = $this->record;

        $this->selectedStudyProgramIds = $activity->studyPrograms()
            ->withoutUnitScope()
            ->pluck('ref_study_programs.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $this->form->fill([
            'unit_key' => (string) $activity->unit_key,
            'ref_academic_period_id' => (int) $activity->ref_academic_period_id,
            'activity_type_code' => (string) $activity->activity_type_code,
            'name' => (string) $activity->name,
            'name_en' => $activity->name_en,
            'group_name' => $activity->group_name,
            'institution_name' => (string) $activity->institution_name,
            'institution_address' => (string) $activity->institution_address,
            'start_date' => $activity->start_date?->toDateString(),
            'end_date' => $activity->end_date?->toDateString(),
            'sk_number' => $activity->sk_number,
            'sk_date' => $activity->sk_date?->toDateString(),
        ]);

        $this->refreshProgramTreeView();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configureActivityForm($schema);
    }

    protected function getEditingActivity(): ?SupportingActivity
    {
        return $this->record instanceof SupportingActivity ? $this->record : null;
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
                ->label(__('supporting_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => SupportingActivityResource::getUrl('view', ['record' => $this->record], panel: 'academic')),

            Action::make('save')
                ->label(__('supporting_activity.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof SupportingActivity && SupportingActivityResource::canEdit($this->record))
                ->action('saveActivity'),
        ];
    }
}
