<?php

namespace App\Filament\Academic\Resources\StudyProgramCurricula;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudyProgramCurricula\Pages\ListStudyProgramCurricula;
use App\Filament\Academic\Resources\StudyProgramCurricula\Pages\ManageCurriculumCourses;
use App\Filament\Academic\Resources\StudyProgramCurricula\Pages\ManageCurriculumEquivalencies;
use App\Filament\Academic\Resources\StudyProgramCurricula\Pages\ManageCurriculumGradeScales;
use App\Filament\Academic\Resources\StudyProgramCurricula\Pages\ManageCurriculumGraduationPredicates;
use App\Filament\Academic\Resources\StudyProgramCurricula\Pages\ViewCurriculumCourse;
use App\Models\Academic\Course;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\User;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Navigation\NavigationItem;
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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Manajemen Kurikulum > Kurikulum Prodi
 * (SEVIMA list_kurikulum).
 *
 * Record sub-navigation (SubNavigationPosition::Start) registers all 4 canonical pages:
 * 1. Mata Kuliah Kurikulum (ManageCurriculumCourses, slug '{record}/mata-kuliah-kurikulum')
 * 2. Skala Nilai (ManageCurriculumGradeScales, slug '{record}/skala-nilai')
 * 3. Ekivalensi Mata Kuliah (ManageCurriculumEquivalencies, slug '{record}/ekivalensi-mata-kuliah')
 * 4. Predikat Kelulusan (ManageCurriculumGraduationPredicates, slug '{record}/predikat-kelulusan')
 */
class StudyProgramCurriculumResource extends Resource
{
    protected static ?string $model = StudyProgramCurriculum::class;

    protected static ?string $slug = 'list-kurikulum';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 2;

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
        return __('academic.curriculum_management.study_program_curricula.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.curriculum_management.study_program_curricula.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.curriculum_management.study_program_curricula.plural_label');
    }

    /**
     * Determine whether the authenticated user may create or mutate study program curricula.
     */
    public static function canManageCurricula(): bool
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
     * Register left record sub-navigation for Kurikulum Prodi detail pages.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ManageCurriculumCourses::class,
            ManageCurriculumGradeScales::class,
            ManageCurriculumEquivalencies::class,
            ManageCurriculumGraduationPredicates::class,
        ]);

        if ($page instanceof ViewCurriculumCourse && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    public static function table(Table $table): Table
    {
        $creditSql = 'COALESCE(SUM(CASE WHEN academic_courses.credits > 0 THEN academic_courses.credits ELSE academic_courses.total_credits END), 0)';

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
                    DB::table('study_program_curriculum_courses')
                        ->join('academic_courses', 'academic_courses.id', '=', 'study_program_curriculum_courses.course_id')
                        ->selectRaw($creditSql)
                        ->whereColumn('study_program_curriculum_courses.study_program_curriculum_id', 'study_program_curricula.id')
                        ->where('study_program_curriculum_courses.is_active', true)
                        ->where('study_program_curriculum_courses.is_mandatory', true),
                    'mandatory_credits_sum',
                )
                ->selectSub(
                    DB::table('study_program_curriculum_courses')
                        ->join('academic_courses', 'academic_courses.id', '=', 'study_program_curriculum_courses.course_id')
                        ->selectRaw($creditSql)
                        ->whereColumn('study_program_curriculum_courses.study_program_curriculum_id', 'study_program_curricula.id')
                        ->where('study_program_curriculum_courses.is_active', true)
                        ->where('study_program_curriculum_courses.is_mandatory', false),
                    'elective_credits_sum',
                )
                ->selectSub(
                    DB::table('study_program_curriculum_courses')
                        ->join('academic_courses', 'academic_courses.id', '=', 'study_program_curriculum_courses.course_id')
                        ->selectRaw($creditSql)
                        ->whereColumn('study_program_curriculum_courses.study_program_curriculum_id', 'study_program_curricula.id')
                        ->where('study_program_curriculum_courses.is_active', true),
                    'total_credits_sum',
                ))
            ->defaultSort(static fn (Builder $query): Builder => $query
                ->orderByDesc('study_program_curricula.curriculum_year')
                ->orderBy('study_program_code_sort'))
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('academic.curriculum_management.study_program_curricula.columns.curriculum_year'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.code')
                    ->label(__('academic.curriculum_management.study_program_curricula.columns.program_code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'studyProgram',
                            static fn (Builder $programQuery): Builder => $programQuery
                                ->withoutUnitScope()
                                ->where('code', 'like', '%'.$search.'%'),
                        ),
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('study_program_code_sort', $direction),
                    ),
                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.curriculum_management.study_program_curricula.columns.study_program'))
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
                ColumnGroup::make(__('academic.curriculum_management.study_program_curricula.columns.credit_distribution'), [
                    TextColumn::make('mandatory_credits_sum')
                        ->label(__('academic.curriculum_management.study_program_curricula.columns.mandatory_credits'))
                        ->formatStateUsing(static fn (mixed $state): string => Course::formatDecimalNumber($state ?? 0))
                        ->alignEnd()
                        ->sortable(
                            query: static fn (Builder $query, string $direction): Builder => $query
                                ->orderBy('mandatory_credits_sum', $direction),
                        ),
                    TextColumn::make('elective_credits_sum')
                        ->label(__('academic.curriculum_management.study_program_curricula.columns.elective_credits'))
                        ->formatStateUsing(static fn (mixed $state): string => Course::formatDecimalNumber($state ?? 0))
                        ->alignEnd()
                        ->sortable(
                            query: static fn (Builder $query, string $direction): Builder => $query
                                ->orderBy('elective_credits_sum', $direction),
                        ),
                    TextColumn::make('total_credits_sum')
                        ->label(__('academic.curriculum_management.study_program_curricula.columns.total_credits'))
                        ->weight(FontWeight::Bold)
                        ->formatStateUsing(static fn (mixed $state): string => Course::formatDecimalNumber($state ?? 0))
                        ->alignEnd()
                        ->sortable(
                            query: static fn (Builder $query, string $direction): Builder => $query
                                ->orderBy('total_credits_sum', $direction),
                        ),
                ])->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('curriculum_year')
                    ->label(__('academic.curriculum_management.study_program_curricula.filters.curriculum_year'))
                    ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getCurriculumYearOptions())
                    ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.all_curriculum_years'))
                    ->searchable()
                    ->native(false),
                SelectFilter::make('education_level')
                    ->label(__('academic.curriculum_management.study_program_curricula.filters.education_level'))
                    ->options(static fn (): array => app(StudyProgramCurriculumService::class)->getEducationLevelOptions())
                    ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.all_education_levels'))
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
                    ->label(__('academic.curriculum_management.study_program_curricula.filters.study_program'))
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
                    ->label(__('academic.curriculum_management.study_program_curricula.actions.view'))
                    ->tooltip(__('academic.curriculum_management.study_program_curricula.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (StudyProgramCurriculum $record): string => self::getUrl('courses', ['record' => $record])),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.study_program_curricula.empty.table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudyProgramCurricula::route('/'),
            'courses' => ManageCurriculumCourses::route('/{record}/mata-kuliah-kurikulum'),
            'grade-scales' => ManageCurriculumGradeScales::route('/{record}/skala-nilai'),
            'equivalencies' => ManageCurriculumEquivalencies::route('/{record}/ekivalensi-mata-kuliah'),
            'graduation-predicates' => ManageCurriculumGraduationPredicates::route('/{record}/predikat-kelulusan'),
            'course-detail' => ViewCurriculumCourse::route('/{record}/mata-kuliah-kurikulum/{curriculumCourse}'),
        ];
    }
}
