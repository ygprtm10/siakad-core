<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\Pages\Concerns\InteractsWithSupportingActivityForm;
use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\SupportingActivity;
use App\Services\Academic\SupportingActivityService;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Kegiatan Pendukung (list-kkn/tambah).
 */
class CreateSupportingActivity extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithSupportingActivityForm;

    protected static string $resource = SupportingActivityResource::class;

    protected string $view = 'filament.academic.pages.supporting-activities.supporting-activity-form';

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.create_title');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.actions.add');
    }

    public function mount(): void
    {
        abort_unless(SupportingActivityResource::canCreate(), 403);

        $service = app(SupportingActivityService::class);
        $defaultUnitKey = $service->resolveDefaultUnitKey();

        $this->selectedStudyProgramIds = $service->resolveLeafStudyProgramIds($defaultUnitKey);

        $this->form->fill([
            'unit_key' => $defaultUnitKey,
            'ref_academic_period_id' => $service->resolveDefaultAcademicPeriodId(),
            'activity_type_code' => SupportingActivity::TYPE_KKN,
            'name' => '',
            'name_en' => null,
            'group_name' => null,
            'institution_name' => '',
            'institution_address' => '',
            'start_date' => null,
            'end_date' => null,
            'sk_number' => null,
            'sk_date' => null,
        ]);

        $this->refreshProgramTreeView();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configureActivityForm($schema);
    }

    protected function getEditingActivity(): ?SupportingActivity
    {
        return null;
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
                ->url(static fn (): string => SupportingActivityResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('supporting_activity.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(static fn (): bool => SupportingActivityResource::canCreate())
                ->action('saveActivity'),
        ];
    }
}
