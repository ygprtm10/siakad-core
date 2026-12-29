<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassEnrollment;
use App\Models\Academic\KmStudent;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * 2nd Record Sub-Navigation Tab (KRS Mahasiswa) for KmStudentResource ({record}/krs).
 */
class ManageKmStudentKrs extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = KmStudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.km-students.table-tab';

    /**
     * Logic-free student summary strip payload.
     *
     * @var array<string, string>
     */
    public array $summaryStrip = [];

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.students.tabs.krs');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.krs.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.students.krs.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('kampus_berdampak.students.tabs.krs');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof KmStudent && KmStudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var KmStudent $student */
        $student = $this->record;
        $this->summaryStrip = app(KampusBerdampakService::class)->buildStudentSummaryStrip($student);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('kampus_berdampak.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => KmStudentResource::getUrl('index', panel: 'academic')),

            Action::make('addKrs')
                ->label(__('kampus_berdampak.actions.add_krs'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof KmStudent && KmStudentResource::canEdit($this->record))
                ->modalHeading(__('kampus_berdampak.students.krs.modal_heading'))
                ->modalSubmitActionLabel(__('kampus_berdampak.actions.save'))
                ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                ->schema([
                    Select::make('km_class_id')
                        ->label(__('kampus_berdampak.students.krs.select_class'))
                        ->options(function (): array {
                            /** @var KmStudent $student */
                            $student = $this->record;
                            $enrolledIds = KmClassEnrollment::query()
                                ->where('km_student_id', $student->getKey())
                                ->pluck('km_class_id')
                                ->all();

                            return KmClass::query()
                                ->withoutUnitScope()
                                ->with(['course:id,code,name', 'academicPeriod:id,name'])
                                ->whereNotIn('id', $enrolledIds)
                                ->orderByDesc('ref_academic_period_id')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(static fn (KmClass $cls): array => [
                                    (int) $cls->getKey() => sprintf(
                                        '[%s] %s',
                                        (string) ($cls->academicPeriod?->name ?? '-'),
                                        $cls->display_label,
                                    ),
                                ])
                                ->all();
                        })
                        ->searchable()
                        ->native(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var KmStudent $student */
                    $student = $this->record;
                    abort_unless(KmStudentResource::canEdit($student), 403);

                    $class = KmClass::query()->withoutUnitScope()->findOrFail((int) $data['km_class_id']);

                    try {
                        app(KampusBerdampakService::class)->enrollStudentInClass($student, $class);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        return;
                    }

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('kampus_berdampak.students.notifications.krs_added'))
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var KmStudent $student */
                $student = $this->record;

                return KmClassEnrollment::query()
                    ->with(['kmClass.course', 'kmClass.academicPeriod', 'kmClass.lecturers.employee', 'kmClass.schedules.room'])
                    ->where('km_student_id', $student->getKey())
                    ->orderBy('id');
            })
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('kampus_berdampak.students.krs.period_filter'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $periodId = $data['value'] ?? null;
                        if (! is_numeric($periodId)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'kmClass',
                            static fn (Builder $cls): Builder => $cls->withoutUnitScope()->where('ref_academic_period_id', (int) $periodId),
                        );
                    }),
            ])
            ->columns([
                TextColumn::make('kmClass.course.code')
                    ->label(__('kampus_berdampak.students.krs.columns.course_code'))
                    ->weight('semibold')
                    ->placeholder('-'),

                TextColumn::make('kmClass.course.name')
                    ->label(__('kampus_berdampak.students.krs.columns.course_name'))
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('kmClass.name')
                    ->label(__('kampus_berdampak.students.krs.columns.class_name'))
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                TextColumn::make('kmClass.effective_credits')
                    ->label(__('kampus_berdampak.students.krs.columns.credits'))
                    ->alignCenter(),

                TextColumn::make('kmClass.lecturer_names_summary')
                    ->label(__('kampus_berdampak.students.krs.columns.lecturers'))
                    ->wrap(),

                TextColumn::make('kmClass.weekly_schedule_summary')
                    ->label(__('kampus_berdampak.students.krs.columns.schedule'))
                    ->wrap(),
            ])
            ->recordActionsColumnLabel(__('kampus_berdampak.students.columns.actions'))
            ->recordActions([
                Action::make('removeKrs')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('kampus_berdampak.actions.delete'))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('kampus_berdampak.students.modals.remove_krs_heading'))
                    ->modalDescription(__('kampus_berdampak.students.modals.remove_krs_description'))
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->visible(fn (): bool => $this->record instanceof KmStudent && KmStudentResource::canEdit($this->record))
                    ->action(function (KmClassEnrollment $record): void {
                        app(KampusBerdampakService::class)->unenrollStudent($record);
                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('kampus_berdampak.students.notifications.krs_removed'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('kampus_berdampak.students.krs.empty'));
    }
}
