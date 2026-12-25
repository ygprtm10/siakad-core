<?php

namespace App\Filament\Academic\Resources\OutcomeManagements;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\OutcomeManagements\Pages\ListOutcomeManagements;
use App\Filament\Academic\Resources\OutcomeManagements\Pages\ManageCurriculumCplCourseMapping;
use App\Filament\Academic\Resources\OutcomeManagements\Pages\ManageCurriculumCpls;
use App\Filament\Academic\Resources\OutcomeManagements\Pages\ManageGraduateProfiles;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\User;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Js;
use Livewire\Component;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Manajemen Kurikulum > Manajemen Capaian
 * (SEVIMA list_capaian). Uses the $navigationParentItem nested sidebar pattern without a Filament Cluster.
 *
 * Record sub-navigation (SubNavigationPosition::Start) registers all 3 pages:
 * 1. Manajemen PL (ManageGraduateProfiles, slug '{record}/manajemen-pl')
 * 2. Manajemen CPL (ManageCurriculumCpls, slug '{record}/manajemen-cpl')
 * 3. Pemetaan CPL -> MK (ManageCurriculumCplCourseMapping, slug '{record}/pemetaan-cpl-mk')
 *
 * TODO: Add Salin Data and Cetak Laporan header buttons on ManageCurriculumCplCourseMapping in the next prompt.
 */
class OutcomeManagementResource extends Resource
{
    protected static ?string $model = StudyProgramCurriculum::class;

    protected static ?string $slug = 'list-capaian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'curriculum_year';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.curriculum_management.cluster_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.outcome_management.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.curriculum_management.outcome_management.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.curriculum_management.outcome_management.plural_label');
    }

    /**
     * Determine whether the authenticated user may create or mutate OBE outcome records.
     */
    public static function canManageOutcomes(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active || $user->isExpired()) {
            return false;
        }

        return $user->hasRole(UserRole::SuperAdmin->value)
            || $user->can('Update:StudyProgramCurriculum')
            || $user->can('Create:StudyProgramCurriculum')
            || $user->can('Update:Curriculum')
            || $user->can('Create:Curriculum')
            || $user->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    /**
     * Register left record sub-navigation for Manajemen Capaian detail pages.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ManageGraduateProfiles::class,
            ManageCurriculumCpls::class,
            ManageCurriculumCplCourseMapping::class,
        ]);
    }

    /**
     * Build the Manajemen Capaian list table with 3 top filters, grouped Status Pengisian badges,
     * bulk Cetak Laporan action, and View action linking to Manajemen PL.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with('studyProgram')
                ->select('study_program_curricula.*')
                ->selectSub(
                    DB::table('ref_study_programs')
                        ->select('code')
                        ->whereColumn('ref_study_programs.id', 'study_program_curricula.study_program_id')
                        ->limit(1),
                    'study_program_code_sort',
                )
                ->selectSub(
                    DB::table('ref_study_programs')
                        ->select('name')
                        ->whereColumn('ref_study_programs.id', 'study_program_curricula.study_program_id')
                        ->limit(1),
                    'study_program_name_sort',
                )
                ->selectSub(
                    DB::table('ref_study_programs')
                        ->select('head_of_program_name')
                        ->whereColumn('ref_study_programs.id', 'study_program_curricula.study_program_id')
                        ->limit(1),
                    'head_of_program_name_sort',
                )
                ->selectSub(
                    DB::table('study_program_graduate_profiles')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('study_program_graduate_profiles.study_program_curriculum_id', 'study_program_curricula.id'),
                    'pl_count_agg',
                )
                ->selectSub(
                    DB::table('study_program_cpls')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('study_program_cpls.study_program_id', 'study_program_curricula.study_program_id')
                        ->whereColumn('study_program_cpls.curriculum_year', 'study_program_curricula.curriculum_year'),
                    'cpl_count_agg',
                )
                ->selectSub(
                    DB::table('study_program_curriculum_courses')
                        ->selectRaw('COUNT(DISTINCT study_program_curriculum_courses.course_id)')
                        ->whereColumn('study_program_curriculum_courses.study_program_curriculum_id', 'study_program_curricula.id')
                        ->where('study_program_curriculum_courses.is_active', true),
                    'active_course_count_agg',
                )
                ->selectSub(
                    DB::table('study_program_curriculum_courses')
                        ->selectRaw('COUNT(DISTINCT study_program_curriculum_courses.course_id)')
                        ->whereColumn('study_program_curriculum_courses.study_program_curriculum_id', 'study_program_curricula.id')
                        ->where('study_program_curriculum_courses.is_active', true)
                        ->whereExists(static function ($subQuery): void {
                            $subQuery->selectRaw('1')
                                ->from('course_cpl_mappings')
                                ->join('study_program_cpls', 'study_program_cpls.id', '=', 'course_cpl_mappings.study_program_cpl_id')
                                ->whereColumn('course_cpl_mappings.course_id', 'study_program_curriculum_courses.course_id')
                                ->whereColumn('study_program_cpls.study_program_id', 'study_program_curricula.study_program_id')
                                ->whereColumn('study_program_cpls.curriculum_year', 'study_program_curricula.curriculum_year');
                        }),
                    'mapped_course_count_agg',
                ))
            ->defaultSort(static fn (Builder $query): Builder => $query
                ->orderByDesc('study_program_curricula.curriculum_year')
                ->orderBy('study_program_code_sort'))
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('academic.curriculum_management.outcome_management.columns.curriculum_year'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.curriculum_management.outcome_management.columns.study_program'))
                    ->wrap()
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'studyProgram',
                            static fn (Builder $programQuery): Builder => $programQuery
                                ->withoutUnitScope()
                                ->where('name', 'like', '%'.$search.'%')
                                ->orWhere('code', 'like', '%'.$search.'%')
                                ->orWhere('degree_level', 'like', '%'.$search.'%'),
                        ),
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('study_program_name_sort', $direction),
                    ),

                TextColumn::make('studyProgram.head_of_program_name')
                    ->label(__('academic.curriculum_management.outcome_management.columns.head_of_program'))
                    ->placeholder('-')
                    ->wrap()
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'studyProgram',
                            static fn (Builder $programQuery): Builder => $programQuery
                                ->withoutUnitScope()
                                ->where('head_of_program_name', 'like', '%'.$search.'%'),
                        ),
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('head_of_program_name_sort', $direction),
                    ),

                ColumnGroup::make(__('academic.curriculum_management.outcome_management.columns.completion_status'), [
                    TextColumn::make('pl_count_agg')
                        ->label(__('academic.curriculum_management.outcome_management.columns.pl'))
                        ->badge()
                        ->formatStateUsing(static fn (mixed $state): string => (string) ((int) ($state ?? 0)))
                        ->color(static fn (mixed $state): string => ((int) ($state ?? 0)) > 0 ? 'success' : 'danger')
                        ->alignCenter()
                        ->sortable(
                            query: static fn (Builder $query, string $direction): Builder => $query
                                ->orderBy('pl_count_agg', $direction),
                        ),

                    TextColumn::make('cpl_count_agg')
                        ->label(__('academic.curriculum_management.outcome_management.columns.cpl'))
                        ->badge()
                        ->formatStateUsing(static fn (mixed $state): string => (string) ((int) ($state ?? 0)))
                        ->color(static fn (mixed $state): string => ((int) ($state ?? 0)) > 0 ? 'success' : 'danger')
                        ->alignCenter()
                        ->sortable(
                            query: static fn (Builder $query, string $direction): Builder => $query
                                ->orderBy('cpl_count_agg', $direction),
                        ),

                    TextColumn::make('cpl_mk_percentage')
                        ->label(__('academic.curriculum_management.outcome_management.columns.cpl_mk'))
                        ->state(static fn (StudyProgramCurriculum $record): int => self::resolveRowCplMkPercentage($record))
                        ->badge()
                        ->formatStateUsing(static fn (mixed $state): string => sprintf('%d%%', (int) ($state ?? 0)))
                        ->color(static fn (mixed $state): string => ((int) ($state ?? 0)) > 0 ? 'success' : 'danger')
                        ->alignCenter(),
                ])->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('curriculum_year')
                    ->label(__('academic.curriculum_management.outcome_management.filters.curriculum_year'))
                    ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                    ->placeholder(__('academic.curriculum_management.outcome_management.placeholders.all_curriculum_years'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('education_level')
                    ->label(__('academic.curriculum_management.outcome_management.filters.education_level'))
                    ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getEducationLevelOptions())
                    ->placeholder(__('academic.curriculum_management.outcome_management.placeholders.all_education_levels'))
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $level = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($level === '') {
                            return $query;
                        }

                        return $query->whereHas(
                            'studyProgram',
                            static fn (Builder $programQuery): Builder => $programQuery
                                ->withoutUnitScope()
                                ->where('degree_level', $level),
                        );
                    }),

                SelectFilter::make('prodi_filter')
                    ->label(__('academic.curriculum_management.outcome_management.filters.study_program'))
                    ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getProdiFilterOptions())
                    ->default(static fn (): ?string => app(StudyProgramCurriculumService::class)->resolveDefaultProdiFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitFilterKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(StudyProgramCurriculumService::class)->applyProdiFilter($query, $unitFilterKey);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                Action::make('view')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.outcome_management.actions.view'))
                    ->tooltip(__('academic.curriculum_management.outcome_management.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (StudyProgramCurriculum $record): string => self::getUrl('graduate-profiles', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkAction::make('printReport')
                    ->label(__('academic.curriculum_management.outcome_management.actions.print_report'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records, Component $livewire): void {
                        $ids = $records
                            ->modelKeys();

                        if ($ids === []) {
                            Notification::make()
                                ->warning()
                                ->title(__('academic.curriculum_management.outcome_management.notifications.select_at_least_one'))
                                ->send();

                            return;
                        }

                        $url = route('academic.outcomes.report.print', [
                            'ids' => implode(',', $ids),
                        ]);

                        $livewire->js('window.open('.Js::from($url).', "_blank", "noopener")');
                    }),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.outcome_management.empty.table'));
    }

    /**
     * Compute the CPL -> MK completion percentage for a table row from pre-aggregated counts.
     */
    public static function resolveRowCplMkPercentage(StudyProgramCurriculum $record): int
    {
        $cplCount = (int) ($record->getAttribute('cpl_count_agg') ?? 0);
        $activeCourses = (int) ($record->getAttribute('active_course_count_agg') ?? 0);
        $mappedCourses = (int) ($record->getAttribute('mapped_course_count_agg') ?? 0);

        if ($cplCount <= 0 || $activeCourses <= 0) {
            return 0;
        }

        return min(100, max(0, (int) round(($mappedCourses / $activeCourses) * 100)));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOutcomeManagements::route('/'),
            'graduate-profiles' => ManageGraduateProfiles::route('/{record}/manajemen-pl'),
            'cpls' => ManageCurriculumCpls::route('/{record}/manajemen-cpl'),
            'cpl-course-mapping' => ManageCurriculumCplCourseMapping::route('/{record}/pemetaan-cpl-mk'),
        ];
    }
}
