<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Academic\CoursePackageService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 page for SIM Akademik Perkuliahan > Administrasi > Paket Kuliah (set-paket).
 *
 * Uses the locked $navigationParentItem ('academic.perkuliahan.administrasi') pattern
 * with 2x2 live filters, semester-grouped course package tables, and Set/Hapus Paket modals.
 *
 * @property-read Schema $form
 */
class CoursePackagePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'set-paket';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.academic.pages.course-package';

    /**
     * 2x2 live filter form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filters = [
        'academic_period_id' => null,
        'lecture_system_id' => null,
        'study_program_id' => null,
        'curriculum_year' => null,
    ];

    /**
     * Pre-computed semester package matrix payload for logic-free Blade rendering.
     *
     * @var array<string, mixed>
     */
    public array $matrix = [
        'has_courses' => false,
        'period_parity' => 'all',
        'parity_fallback_used' => false,
        'semesters' => [],
    ];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.administrasi.course_package.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.course_package.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.course_package.subheading');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                $user->hasRole(UserRole::SuperAdmin->value)
                || $user->hasAnyRole(UserRole::academicStaffRoles())
                || $user->can('ViewAny:Student')
            );
    }

    public function mount(): void
    {
        $service = app(CoursePackageService::class);
        $defaultProgramId = $service->resolveDefaultStudyProgramId();

        $this->form->fill([
            'academic_period_id' => $service->resolveDefaultAcademicPeriodId(),
            'lecture_system_id' => $service->resolveDefaultLectureSystemId(),
            'study_program_id' => $defaultProgramId,
            'curriculum_year' => $service->resolveDefaultCurriculumYear($defaultProgramId),
        ]);

        $this->refreshMatrix();
    }

    public function updatedFilters(): void
    {
        $this->refreshMatrix();
    }

    /**
     * 2x2 native Filament 5 filter card (Periode, Sistem Kuliah, Program Studi, Kurikulum).
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filters')
            ->columns(1)
            ->components([
                Section::make()
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('academic_period_id')
                                    ->label(__('academic.administrasi.course_package.filters.period'))
                                    ->options(static fn (): array => app(CoursePackageService::class)->getAcademicPeriodOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshMatrix()),

                                Select::make('lecture_system_id')
                                    ->label(__('academic.administrasi.course_package.filters.lecture_system'))
                                    ->options(static fn (): array => app(CoursePackageService::class)->getLectureSystemOptions())
                                    ->placeholder(__('academic.administrasi.course_package.filters.all_lecture_systems'))
                                    ->searchable()
                                    ->native(false)
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshMatrix()),

                                Select::make('study_program_id')
                                    ->label(__('academic.administrasi.course_package.filters.study_program'))
                                    ->options(static fn (): array => app(CoursePackageService::class)->getStudyProgramOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshMatrix()),

                                Select::make('curriculum_year')
                                    ->label(__('academic.administrasi.course_package.filters.curriculum'))
                                    ->options(static fn (): array => app(CoursePackageService::class)->getCurriculumYearOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->refreshMatrix()),
                            ]),
                    ]),
            ]);
    }

    /**
     * Green "Set Paket" modal action per semester with "Otomatis Validasi KRS" checkbox.
     */
    public function setSemesterPackageAction(): Action
    {
        return Action::make('setSemesterPackage')
            ->label(__('academic.administrasi.course_package.actions.set_package'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->modalHeading(static fn (array $arguments): string => __('academic.administrasi.course_package.modals.set.heading', [
                'semester' => (int) ($arguments['semester'] ?? 1),
            ]))
            ->modalDescription(__('academic.administrasi.course_package.modals.set.description'))
            ->modalWidth('md')
            ->modalSubmitActionLabel(__('academic.administrasi.course_package.actions.set_package'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
            ->modalCancelActionLabel(__('academic.administrasi.course_package.actions.cancel'))
            ->schema([
                Checkbox::make('auto_approve_krs')
                    ->label(__('academic.administrasi.course_package.modals.set.auto_approve_krs'))
                    ->default(true),
            ])
            ->action(function (array $arguments, array $data): void {
                [$periodId, $studyProgramId, $lectureSystemId, $curriculumYear] = $this->resolveActiveScope();
                $semester = (int) ($arguments['semester'] ?? 0);

                if ($periodId === null || $studyProgramId === null || $semester <= 0) {
                    return;
                }

                $result = app(CoursePackageService::class)->applySemesterPackage(
                    periodId: $periodId,
                    studyProgramId: $studyProgramId,
                    lectureSystemId: $lectureSystemId,
                    curriculumYear: $curriculumYear,
                    semester: $semester,
                    autoApproveKrs: (bool) ($data['auto_approve_krs'] ?? true),
                );

                $this->refreshMatrix();

                Notification::make()
                    ->color($result['enrolled_records'] > 0 ? 'success' : 'info')
                    ->title(__('academic.administrasi.course_package.notifications.set_done_title', ['semester' => $semester]))
                    ->body(__('academic.administrasi.course_package.notifications.set_done_body', [
                        'enrolled' => $result['enrolled_records'],
                        'students' => $result['students_affected'],
                        'skipped' => $result['skipped_no_class'],
                    ]))
                    ->send();
            });
    }

    /**
     * Red "Hapus Paket" confirmation modal action per semester.
     */
    public function clearSemesterPackageAction(): Action
    {
        return Action::make('clearSemesterPackage')
            ->label(__('academic.administrasi.course_package.actions.clear_package'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalHeading(static fn (array $arguments): string => __('academic.administrasi.course_package.modals.clear.heading', [
                'semester' => (int) ($arguments['semester'] ?? 1),
            ]))
            ->modalDescription(__('academic.administrasi.course_package.modals.clear.description'))
            ->modalSubmitActionLabel(__('academic.administrasi.course_package.actions.clear_package'))
            ->modalCancelActionLabel(__('academic.administrasi.course_package.actions.cancel'))
            ->action(function (array $arguments): void {
                [$periodId, $studyProgramId, $lectureSystemId, $curriculumYear] = $this->resolveActiveScope();
                $semester = (int) ($arguments['semester'] ?? 0);

                if ($periodId === null || $studyProgramId === null || $semester <= 0) {
                    return;
                }

                $deleted = app(CoursePackageService::class)->clearSemesterPackage(
                    periodId: $periodId,
                    studyProgramId: $studyProgramId,
                    lectureSystemId: $lectureSystemId,
                    curriculumYear: $curriculumYear,
                    semester: $semester,
                );

                $this->refreshMatrix();

                Notification::make()
                    ->color($deleted > 0 ? 'success' : 'info')
                    ->title(__('academic.administrasi.course_package.notifications.clear_done', [
                        'semester' => $semester,
                        'count' => $deleted,
                    ]))
                    ->send();
            });
    }

    /**
     * Refresh the semester-grouped package matrix from active filters.
     */
    public function refreshMatrix(): void
    {
        [$periodId, $studyProgramId, $lectureSystemId, $curriculumYear] = $this->resolveActiveScope();

        if ($periodId === null || $studyProgramId === null || $curriculumYear === '') {
            $this->matrix = [
                'has_courses' => false,
                'period_parity' => 'all',
                'parity_fallback_used' => false,
                'semesters' => [],
            ];

            return;
        }

        $this->matrix = app(CoursePackageService::class)->buildPackageMatrix(
            periodId: $periodId,
            studyProgramId: $studyProgramId,
            lectureSystemId: $lectureSystemId,
            curriculumYear: $curriculumYear,
        );
    }

    /**
     * Resolve normalized [periodId, studyProgramId, lectureSystemId, curriculumYear] tuple.
     *
     * @return array{0: ?int, 1: ?int, 2: ?int, 3: string}
     */
    private function resolveActiveScope(): array
    {
        $rawPeriod = $this->filters['academic_period_id'] ?? null;
        $periodId = is_numeric($rawPeriod) && (int) $rawPeriod > 0 ? (int) $rawPeriod : null;

        $rawProgram = $this->filters['study_program_id'] ?? null;
        $studyProgramId = is_numeric($rawProgram) && (int) $rawProgram > 0 ? (int) $rawProgram : null;

        $rawSystem = $this->filters['lecture_system_id'] ?? null;
        $lectureSystemId = is_numeric($rawSystem) && (int) $rawSystem > 0 ? (int) $rawSystem : null;

        $curriculumYear = trim((string) ($this->filters['curriculum_year'] ?? ''));

        return [$periodId, $studyProgramId, $lectureSystemId, $curriculumYear];
    }
}
