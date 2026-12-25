<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\CourseEvaluationService;
use App\Services\Academic\LectureClassGradingService;
use App\Services\Academic\LectureClassRosterService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Dedicated Komposisi Nilai Kelas page ({record}/nilai-perkuliahan/komposisi) inside
 * LectureClassResource, keeping Nilai Perkuliahan highlighted in the left sub-navigation.
 *
 * Shows Section 1 (Komponen Evaluasi) and Section 2 (Pelaporan Metode Evaluasi grouped
 * into the 6 PDDIKTI Neo Feeder categories), with Ubah Komposisi modal (when unlocked)
 * and amber Aksi dropdown containing ONLY Histori Perubahan.
 */
class ViewLectureClassGradeComposition extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.view-lecture-class-grade-composition';

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free composition & Neo Feeder report payload.
     *
     * @var array<string, mixed>
     */
    public array $compositionData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_grades.composition_page.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_grades.composition_page.breadcrumb');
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

        $this->refreshViewData();
    }

    /**
     * Determine whether the authenticated user can edit composition on this class.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Authoritative check for whether grades on the active class are currently locked.
     */
    public function isGradeLocked(): bool
    {
        return $this->record instanceof LectureClass && (bool) $this->record->is_grade_locked;
    }

    /**
     * Register ALL header actions unconditionally (toggle visibility via ->visible(...)).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToGrades')
                ->label(__('academic.class_data.class_grades.composition_page.back_to_grades'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => LectureClassResource::getUrl('grades', [
                    'record' => $this->record,
                ])),

            Action::make('editComposition')
                ->label(__('academic.class_data.class_grades.composition_page.actions.edit_composition'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && ! $this->isGradeLocked())
                ->modalHeading(__('academic.class_data.class_grades.composition_modal.heading'))
                ->modalWidth('3xl')
                ->modalSubmitActionLabel(__('academic.class_data.class_grades.actions.save_composition'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('academic.class_data.class_grades.actions.cancel'))
                ->fillForm(function (): array {
                    /** @var LectureClass $class */
                    $class = $this->record;

                    return [
                        'components' => app(LectureClassGradingService::class)->buildCompositionFormRows($class),
                    ];
                })
                ->schema([
                    TextEntry::make('weight_total_indicator')
                        ->label(__('academic.class_data.class_grades.composition_modal.total_weight'))
                        ->state(static function (Get $get): string {
                            $rows = is_array($get('components')) ? $get('components') : [];
                            $sum = 0.0;

                            foreach ($rows as $row) {
                                if (is_array($row)) {
                                    $sum += (float) ($row['weight'] ?? 0);
                                }
                            }

                            return CourseEvaluationService::formatPercentage(round($sum, 2));
                        })
                        ->badge()
                        ->color(static function (Get $get): string {
                            $rows = is_array($get('components')) ? $get('components') : [];
                            $sum = 0.0;

                            foreach ($rows as $row) {
                                if (is_array($row)) {
                                    $sum += (float) ($row['weight'] ?? 0);
                                }
                            }

                            return abs(round($sum, 2) - 100.0) <= 0.01 ? 'success' : 'danger';
                        }),

                    Repeater::make('components')
                        ->label(__('academic.class_data.class_grades.composition_modal.components_label'))
                        ->addActionLabel(__('academic.class_data.class_grades.composition_modal.add_component'))
                        ->minItems(1)
                        ->reorderable()
                        ->live()
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 12])
                                ->schema([
                                    Select::make('grade_element_id')
                                        ->label(__('academic.class_data.class_grades.composition_modal.fields.element'))
                                        ->options(static fn (): array => app(CourseEvaluationService::class)->getGradeElementOptions())
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 4]),

                                    Select::make('evaluation_type_code')
                                        ->label(__('academic.class_data.class_grades.composition_modal.fields.evaluation_type'))
                                        ->options(static fn (): array => CourseEvaluationService::evaluationTypeSelectOptions())
                                        ->placeholder('-')
                                        ->native(false)
                                        ->nullable()
                                        ->columnSpan(['default' => 1, 'md' => 4]),

                                    TextInput::make('weight')
                                        ->label(__('academic.class_data.class_grades.composition_modal.fields.weight'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->step('0.01')
                                        ->suffix('%')
                                        ->live(onBlur: true)
                                        ->required()
                                        ->columnSpan(['default' => 1, 'md' => 2]),

                                    Checkbox::make('is_passing_requirement')
                                        ->label(__('academic.class_data.class_grades.composition_modal.fields.passing_requirement'))
                                        ->inline(false)
                                        ->columnSpan(['default' => 1, 'md' => 2]),
                                ]),
                        ]),
                ])
                ->action(function (array $data, Action $action): void {
                    abort_unless($this->canManage(), 403);

                    /** @var LectureClass $class */
                    $class = $this->record;

                    try {
                        app(LectureClassGradingService::class)->updateComposition(
                            class: $class,
                            rows: array_values((array) ($data['components'] ?? [])),
                            userId: auth()->id(),
                        );
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        $action->halt();
                    }

                    $this->refreshViewData();

                    Notification::make()
                        ->success()
                        ->title(__('academic.class_data.class_grades.notifications.composition_saved'))
                        ->send();
                }),

            ActionGroup::make([
                Action::make('compositionHistory')
                    ->label(__('academic.class_data.class_grades.composition_page.actions.history'))
                    ->icon(Heroicon::OutlinedClock)
                    ->url(fn (): string => LectureClassResource::getUrl('composition-history', [
                        'record' => $this->record,
                    ])),
            ])
                ->label(__('academic.class_data.class_grades.composition_page.actions.group_aksi'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),
        ];
    }

    /**
     * Reload the backing LectureClass record and logic-free ViewModel payloads.
     */
    private function refreshViewData(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);
        $this->compositionData = app(LectureClassGradingService::class)->buildClassCompositionViewData($class);
    }
}
