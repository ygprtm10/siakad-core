<?php

namespace App\Filament\Academic\Resources\ShortSemesterCourses\Pages;

use App\Filament\Academic\Resources\ShortSemesterCourses\ShortSemesterCourseResource;
use App\Models\Academic\ShortSemesterCourse;
use App\Models\Academic\ShortSemesterRegistration;
use App\Services\Academic\ShortSemesterCourseService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Detail page for SIM Akademik Perkuliahan > Semester Pendek > Buka Mata Kuliah dan Kelas
 * (list-mkpendek/{record}), featuring summary card and 2 native tabs:
 * - Tab 1: Daftar Pendaftar & Peserta (native Filament 5 Table)
 * - Tab 2: Daftar Kelas Semester Pendek (linked SP classes or empty state)
 */
class ViewShortSemesterCourse extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ShortSemesterCourseResource::class;

    protected string $view = 'filament.academic.pages.short-semester-courses.view-short-semester-course';

    /**
     * Active tab key ('registrations' | 'classes').
     */
    public string $activeTab = 'registrations';

    /**
     * Logic-free detail summary & linked classes view payload.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.courses.detail_title');
    }

    public function getBreadcrumb(): string
    {
        return __('short_semester.actions.detail');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ShortSemesterCourse && ShortSemesterCourseResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->refreshDetailViewData();
    }

    /**
     * Switch active tab cleanly between 'registrations' and 'classes'.
     */
    public function setActiveTab(string $tab): void
    {
        if (in_array($tab, ['registrations', 'classes'], true)) {
            $this->activeTab = $tab;
        }
    }

    /**
     * Native Filament 5 Table for Tab 1 (Daftar Pendaftar & Peserta).
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ShortSemesterRegistration::query()
                ->with(['student.studyProgram', 'student.lectureSystem', 'student.entryPeriod'])
                ->where('short_semester_course_id', (int) $this->record->getKey())
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('short_semester.columns.actions'))
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('short_semester.courses.registrants_table.nim'))
                    ->state(static fn (ShortSemesterRegistration $record): string => (string) ($record->student?->nim ?: '-'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->whereHas('student', static function (Builder $studentQuery) use ($like): void {
                            $studentQuery->withoutUnitScope()
                                ->where(static function (Builder $inner) use ($like): void {
                                    $inner->where('nim', 'like', $like)
                                        ->orWhere('full_name', 'like', $like);
                                });
                        });
                    })
                    ->wrap(false),

                TextColumn::make('student.full_name')
                    ->label(__('short_semester.courses.registrants_table.full_name'))
                    ->state(static fn (ShortSemesterRegistration $record): string => (string) ($record->student?->full_name ?: '-'))
                    ->wrap(),

                TextColumn::make('cohort_display')
                    ->label(__('short_semester.courses.registrants_table.cohort'))
                    ->state(static function (ShortSemesterRegistration $record): string {
                        $student = $record->student;

                        if ($student === null) {
                            return '-';
                        }

                        return $student->cohort_year !== null
                            ? (string) $student->cohort_year
                            : ($student->entryPeriod?->academic_year ?: '-');
                    })
                    ->alignCenter(),

                TextColumn::make('semester_display')
                    ->label(__('short_semester.courses.registrants_table.semester'))
                    ->state(static fn (ShortSemesterRegistration $record): string => (string) ($record->student?->current_semester ?? 1))
                    ->alignCenter(),

                TextColumn::make('study_program_display')
                    ->label(__('short_semester.courses.registrants_table.study_program'))
                    ->state(static fn (ShortSemesterRegistration $record): string => $record->student?->studyProgram?->formatted_name ?: '-')
                    ->wrap(),

                TextColumn::make('lecture_system_display')
                    ->label(__('short_semester.courses.registrants_table.lecture_system'))
                    ->state(static function (ShortSemesterRegistration $record): string {
                        $student = $record->student;

                        if ($student === null) {
                            return '-';
                        }

                        return $student->lectureSystem?->name
                            ?: (filled($student->learning_system) ? (string) $student->learning_system : '-');
                    })
                    ->wrap(),

                TextColumn::make('status')
                    ->label(__('short_semester.courses.columns.status'))
                    ->state(static fn (ShortSemesterRegistration $record): string => ShortSemesterCourseService::registrationStatusLabel($record->status))
                    ->badge()
                    ->color(static fn (ShortSemesterRegistration $record): string => ShortSemesterCourseService::registrationStatusColor($record->status))
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('deleteRegistration')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('short_semester.actions.delete'))
                    ->visible(fn (): bool => $this->record instanceof ShortSemesterCourse
                        && ShortSemesterCourseResource::canDelete($this->record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('short_semester.courses.modals.delete_registration.heading'))
                    ->modalDescription(__('short_semester.courses.modals.delete_registration.description'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->action(function (ShortSemesterRegistration $record): void {
                        abort_unless(ShortSemesterCourseResource::canDelete($this->record), 403);

                        app(ShortSemesterCourseService::class)->removeRegistration($record);
                        $this->record->refresh();
                        $this->refreshDetailViewData();

                        Notification::make()
                            ->success()
                            ->title(__('short_semester.courses.notifications.registration_deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('short_semester.courses.registrants_table.empty'));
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
                ->label(__('short_semester.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => ShortSemesterCourseResource::getUrl('index', panel: 'academic')),

            Action::make('addRegistrants')
                ->label(__('short_semester.courses.actions.add_registrants_short'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => ShortSemesterCourseResource::canCreate())
                ->url(fn (): string => ShortSemesterCourseResource::getUrl(
                    'create',
                    [
                        'period_id' => $this->record->short_semester_period_id,
                        'curriculum_year' => $this->record->curriculum_year,
                        'course_id' => $this->record->course_id,
                    ],
                    panel: 'academic',
                )),

            Action::make('delete')
                ->label(__('short_semester.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof ShortSemesterCourse
                    && ShortSemesterCourseResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('short_semester.courses.modals.delete_offering.heading'))
                ->modalDescription(__('short_semester.courses.modals.delete_offering.description'))
                ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                ->action(function (): void {
                    /** @var ShortSemesterCourse $offering */
                    $offering = $this->getRecord();
                    abort_unless(ShortSemesterCourseResource::canDelete($offering), 403);

                    app(ShortSemesterCourseService::class)->deleteOffering($offering);

                    Notification::make()
                        ->success()
                        ->title(__('short_semester.courses.notifications.offering_deleted'))
                        ->send();

                    $this->redirect(ShortSemesterCourseResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }

    /**
     * Refresh the logic-free summary card and linked SP classes data.
     */
    protected function refreshDetailViewData(): void
    {
        /** @var ShortSemesterCourse $offering */
        $offering = $this->getRecord();
        $this->detailViewData = app(ShortSemesterCourseService::class)->buildCourseDetailViewData($offering);
    }
}
