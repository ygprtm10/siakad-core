<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationPeriodService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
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
 * Record Sub-Navigation Tab 2 (Periode Yudisium) for GraduationPeriodResource
 * (list-wisuda/{record}/periode-yudisium).
 *
 * Allows instant live attach/detach of YudisiumPeriod rows per year via native
 * Filament checkboxes backed by the graduation_period_yudisium_period pivot.
 */
class ManageGraduationYudisiumPeriods extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = GraduationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.academic.pages.graduation-periods.manage-yudisium-periods';

    /**
     * Logic-free 2-column summary strip payload.
     *
     * @var array{name: string, academic_period_name: string}
     */
    public array $summaryViewData = [
        'name' => '-',
        'academic_period_name' => '-',
    ];

    /**
     * Native Filament filter form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [];

    /**
     * Active filter year (defaults to latest year, e.g. 2026).
     */
    public int $selectedYear = 2026;

    /**
     * View-ready YudisiumPeriod checkbox list for the selected year.
     *
     * @var list<array{id: int, code: string, name: string, academic_period_name: string, is_attached: bool}>
     */
    public array $yudisiumItems = [];

    public static function getNavigationLabel(): string
    {
        return __('graduation_period.subnav.yudisium_periods');
    }

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.yudisium_periods.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_period.yudisium_periods.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('graduation_period.subnav.yudisium_periods');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof GraduationPeriod && GraduationPeriodResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $service = app(GraduationPeriodService::class);

        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;

        $this->summaryViewData = $service->buildSummaryHeader($graduation);
        $this->selectedYear = $service->resolveDefaultYudisiumYear();
        $this->form->fill([
            'year' => $this->selectedYear,
        ]);

        $this->reloadYudisiumItems();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filterData')
            ->columns(1)
            ->components([
                Select::make('year')
                    ->label(__('graduation_period.filters.year'))
                    ->options(static fn (): array => app(GraduationPeriodService::class)->getAvailableYearsForYudisiumPeriods())
                    ->selectablePlaceholder(false)
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        if (is_numeric($state) && (int) $state > 0) {
                            $this->selectedYear = (int) $state;
                            $this->reloadYudisiumItems();
                        }
                    }),
            ]);
    }

    public function canManage(): bool
    {
        return $this->record instanceof GraduationPeriod
            && GraduationPeriodResource::canEdit($this->record);
    }

    /**
     * Instant live checkbox attach/detach handler.
     */
    public function toggleYudisiumPeriod(int $yudisiumPeriodId, bool $attached): void
    {
        abort_unless($this->canManage(), 403);

        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;

        try {
            app(GraduationPeriodService::class)->toggleYudisiumPeriod(
                $graduation,
                $yudisiumPeriodId,
                $attached,
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            Notification::make()
                ->danger()
                ->title(is_string($message) ? $message : __('graduation_period.validation.yudisium_period_not_found'))
                ->send();

            return;
        }

        $this->reloadYudisiumItems();

        Notification::make()
            ->success()
            ->title($attached
                ? __('graduation_period.notifications.yudisium_attached')
                : __('graduation_period.notifications.yudisium_detached'))
            ->send();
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
                ->label(__('graduation_period.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => GraduationPeriodResource::getUrl('index', panel: 'academic')),
        ];
    }

    private function reloadYudisiumItems(): void
    {
        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;
        $this->yudisiumItems = app(GraduationPeriodService::class)
            ->listYudisiumPeriodsByYear($graduation, $this->selectedYear);
    }
}
