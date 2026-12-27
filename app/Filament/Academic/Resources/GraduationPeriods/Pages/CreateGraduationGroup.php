<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\Concerns\InteractsWithGraduationGroupForm;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationManagementService;
use App\Services\Academic\GraduationPeriodService;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create Kelompok Wisuda page (list-wisuda/{record}/kelompok-wisuda/tambah),
 * keeping Kelompok Wisuda highlighted in the left record sub-navigation.
 */
class CreateGraduationGroup extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithGraduationGroupForm;
    use InteractsWithRecord;

    protected static string $resource = GraduationPeriodResource::class;

    protected string $view = 'filament.academic.pages.graduation-periods.form-graduation-group';

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.groups.create_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_period.groups.title');
    }

    public function getBreadcrumb(): string
    {
        return __('graduation_period.groups.create_title');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof GraduationPeriod && GraduationPeriodResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;
        $this->summaryViewData = app(GraduationPeriodService::class)->buildSummaryHeader($graduation);
        $this->eligibleCountsByProgram = app(GraduationManagementService::class)
            ->buildEligibleProgramCountsForGraduation($graduation);

        $this->form->fill([
            'name' => '',
            'ceremony_date' => now()->toDateString(),
            'venue' => '',
            'start_time' => '08:00',
            'end_time' => '12:00',
            'invitations_per_participant' => 2,
            'seat_capacity' => 0,
            'persons_per_invitation' => 1,
        ]);

        $this->selectedStudyProgramIds = [];
        $this->refreshGroupTreeAndCounters();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configureGroupForm($schema);
    }

    protected function getEditingGroup(): ?GraduationGroup
    {
        return null;
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('graduation_period.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => GraduationPeriodResource::getUrl('groups', ['record' => $this->record], panel: 'academic')),

            Action::make('save')
                ->label(__('graduation_period.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof GraduationPeriod && GraduationPeriodResource::canEdit($this->record))
                ->action('saveGroup'),
        ];
    }
}
