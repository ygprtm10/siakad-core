<?php

namespace App\Filament\Academic\Resources\YudisiumPeriods\Pages;

use App\Filament\Academic\Resources\YudisiumPeriods\Pages\Concerns\InteractsWithYudisiumPeriodForm;
use App\Filament\Academic\Resources\YudisiumPeriods\YudisiumPeriodResource;
use App\Models\Academic\YudisiumPeriod;
use App\Services\Academic\YudisiumService;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Data Yudisium > Periode Yudisium
 * (slug: ms-periodewisuda/tambah, heading: Pengaturan Periode Yudisium).
 */
class CreateYudisiumPeriod extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithYudisiumPeriodForm;

    protected static string $resource = YudisiumPeriodResource::class;

    protected string $view = 'filament.academic.pages.yudisium.yudisium-period-form';

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.periods.settings_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.add');
    }

    public function mount(): void
    {
        abort_unless(YudisiumPeriodResource::canCreate(), 403);

        $this->hasParticipants = false;
        $this->lockedStudyProgramIds = [];
        $this->selectedStudyProgramIds = [];

        $this->form->fill([
            'ref_academic_period_id' => app(YudisiumService::class)->resolveDefaultAcademicPeriodId(),
            'name' => '',
            'status' => YudisiumPeriod::STATUS_PUBLISHED,
            'registration_start_date' => null,
            'registration_end_date' => null,
            'auto_graduation_predicate' => true,
        ]);

        $this->refreshProgramTreeView();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configurePeriodForm($schema);
    }

    protected function getEditingPeriod(): ?YudisiumPeriod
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
                ->label(__('yudisium.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => YudisiumPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('yudisium.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(static fn (): bool => YudisiumPeriodResource::canCreate())
                ->action('savePeriod'),
        ];
    }
}
