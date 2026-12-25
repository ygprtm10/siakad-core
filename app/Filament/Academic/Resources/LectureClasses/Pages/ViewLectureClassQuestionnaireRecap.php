<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassQuestionnaireService;
use App\Services\Academic\LectureClassRosterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Rekap Kuesioner ({record}/rekap-kuesioner).
 *
 * Displays the overflow-safe class summary strip, native Filament 5 filters
 * (Dosen Pengajar & Jenis Kuesioner), respondent counter, closed-question recap table,
 * and Open Question table.
 *
 * @property-read Schema $form
 */
class ViewLectureClassQuestionnaireRecap extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.lecture-classes.view-lecture-class-questionnaire-recap';

    /**
     * Native Filament 5 filter form state (Dosen Pengajar & Jenis Kuesioner).
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [
        'selected_employee_id' => null,
        'selected_category' => null,
    ];

    /**
     * Logic-free class summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free questionnaire recap view payload.
     *
     * @var array<string, mixed>
     */
    public array $recap = [
        'respondents_count' => 0,
        'total_enrolled' => 0,
        'has_scale_questions' => false,
        'has_open_questions' => false,
        'scale_questions' => [],
        'open_questions' => [],
    ];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_questionnaire.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_questionnaire.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_questionnaire.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_questionnaire.navigation_label');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var LectureClass $class */
        $class = $this->record;
        $questionnaireService = app(LectureClassQuestionnaireService::class);
        $defaultEmployeeId = $questionnaireService->resolveDefaultEmployeeId($class);

        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);

        $this->form->fill([
            'selected_employee_id' => $defaultEmployeeId,
            'selected_category' => null,
        ]);

        $this->refreshRecapData();
    }

    /**
     * Recompute questionnaire recap whenever any filter state property updates.
     */
    public function updatedFilterData(): void
    {
        $this->refreshRecapData();
    }

    /**
     * Native Filament 5 2-column filter schema (Dosen Pengajar & Jenis Kuesioner).
     */
    public function form(Schema $schema): Schema
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $questionnaireService = app(LectureClassQuestionnaireService::class);

        return $schema
            ->statePath('filterData')
            ->components([
                Grid::make(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('selected_employee_id')
                            ->label(__('academic.class_data.class_questionnaire.filters.lecturer'))
                            ->options(fn (): array => $questionnaireService->getClassLecturerOptions($class))
                            ->placeholder(__('academic.class_data.class_questionnaire.placeholders.select_lecturer'))
                            ->native(false)
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (): void {
                                $this->refreshRecapData();
                            }),

                        Select::make('selected_category')
                            ->label(__('academic.class_data.class_questionnaire.filters.category'))
                            ->options(fn (): array => $questionnaireService->getCategoryOptions((int) $class->ref_academic_period_id))
                            ->placeholder(__('academic.class_data.class_questionnaire.placeholders.all_categories'))
                            ->native(false)
                            ->searchable()
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(function (): void {
                                $this->refreshRecapData();
                            }),
                    ]),
            ]);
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
                ->label(__('academic.class_data.class_questionnaire.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * Rebuild logic-free recap data from the current filter selections.
     */
    private function refreshRecapData(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;

        $rawEmployeeId = $this->filterData['selected_employee_id'] ?? null;
        $employeeId = is_numeric($rawEmployeeId) && (int) $rawEmployeeId > 0
            ? (int) $rawEmployeeId
            : null;

        $rawCategory = $this->filterData['selected_category'] ?? null;
        $category = is_string($rawCategory) && trim($rawCategory) !== ''
            ? trim($rawCategory)
            : null;

        $this->recap = app(LectureClassQuestionnaireService::class)->buildRecapViewData(
            class: $class,
            employeeId: $employeeId,
            category: $category,
        );
    }
}
