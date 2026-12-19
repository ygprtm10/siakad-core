<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses;

use App\Enums\UserRole;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ListCourses;
use App\Filament\Academic\Clusters\CurriculumManagementCluster;
use App\Models\Academic\Course;
use App\Models\User;
use App\Services\Academic\CourseCatalogService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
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

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Manajemen Kurikulum > Mata Kuliah
 * (SEVIMA list_matakuliah).
 *
 * TODO (Deferred to Next Prompt — data_matakuliah & Row Actions):
 * - Add table row actions: prerequisite chain action, View (eye) action, and Delete (trash) action.
 * - Add DeleteBulkAction inside the bulk toolbar once delete guard rules are finalized.
 * - Register CreateCourse, ViewCourse, and EditCourse pages (data_matakuliah form & tabs).
 * - Replace boolean has_cpl / has_cpmk flags with dynamic OBE calculations when Manajemen Capaian is built.
 */
class CourseResource extends Resource
{
    protected static ?string $cluster = CurriculumManagementCluster::class;

    protected static ?string $model = Course::class;

    protected static ?string $slug = 'list-matakuliah';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.curriculum_management.courses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.curriculum_management.courses.plural_label');
    }

    /**
     * Determine whether the authenticated user may execute course catalog mutations
     * such as Salin MK, Import RPS, or Edit Jenis MK.
     */
    public static function canManageCatalog(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active || $user->isExpired()) {
            return false;
        }

        return $user->hasRole(UserRole::SuperAdmin->value)
            || $user->can('Update:Course')
            || $user->can('Create:Course')
            || $user->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with(['courseType', 'courseGroup', 'studyProgram'])
                ->withExists('rps'))
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('academic.curriculum_management.courses.columns.curriculum_year'))
                    ->formatStateUsing(static fn (Course $record): string => $record->curriculum_year_label)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('academic.curriculum_management.courses.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.curriculum_management.courses.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('credits')
                    ->label(__('academic.curriculum_management.courses.columns.credits'))
                    ->formatStateUsing(static fn (Course $record): string => $record->formatted_credits)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('courseType.name')
                    ->label(__('academic.curriculum_management.courses.columns.course_type'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.curriculum_management.courses.columns.study_program'))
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
                    ),
                ColumnGroup::make(__('academic.curriculum_management.courses.columns.fill_status'), [
                    TextColumn::make('rps_exists')
                        ->label(__('academic.curriculum_management.courses.columns.rps'))
                        ->badge()
                        ->alignCenter()
                        ->getStateUsing(static fn (Course $record): bool => $record->has_rps)
                        ->formatStateUsing(static fn (bool $state): string => $state
                            ? __('academic.curriculum_management.courses.status.filled')
                            : __('academic.curriculum_management.courses.status.unfilled'))
                        ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                    TextColumn::make('has_cpl')
                        ->label(__('academic.curriculum_management.courses.columns.cpl'))
                        ->badge()
                        ->alignCenter()
                        ->formatStateUsing(static fn (bool $state): string => $state
                            ? __('academic.curriculum_management.courses.status.filled')
                            : __('academic.curriculum_management.courses.status.unfilled'))
                        ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                    TextColumn::make('has_cpmk')
                        ->label(__('academic.curriculum_management.courses.columns.cpmk'))
                        ->badge()
                        ->alignCenter()
                        ->formatStateUsing(static fn (bool $state): string => $state
                            ? __('academic.curriculum_management.courses.status.filled')
                            : __('academic.curriculum_management.courses.status.unfilled'))
                        ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                ])->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('curriculum_year')
                    ->label(__('academic.curriculum_management.courses.filters.curriculum_year'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getCurriculumYearOptions())
                    ->placeholder(__('academic.curriculum_management.courses.placeholders.all_curriculum_years'))
                    ->searchable()
                    ->native(false),
                SelectFilter::make('course_type_id')
                    ->label(__('academic.curriculum_management.courses.filters.course_type'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getCourseTypeOptions())
                    ->placeholder(__('academic.curriculum_management.courses.placeholders.all_course_types'))
                    ->searchable()
                    ->native(false),
                SelectFilter::make('prodi_pengampu')
                    ->label(__('academic.curriculum_management.courses.filters.study_program'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getProdiFilterOptions())
                    ->default(static fn (): ?string => app(CourseCatalogService::class)->resolveDefaultProdiFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitFilterKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(CourseCatalogService::class)->applyProdiFilter($query, $unitFilterKey);
                    }),
                SelectFilter::make('course_group_id')
                    ->label(__('academic.curriculum_management.courses.filters.course_group'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getCourseGroupOptions())
                    ->placeholder(__('academic.curriculum_management.courses.placeholders.all_course_groups'))
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                // TODO (Deferred): Add prerequisite chain, View (eye), and Delete (trash) row actions.
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('editCourseType')
                        ->label(__('academic.curriculum_management.courses.actions.edit_course_type'))
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->visible(static fn (): bool => self::canManageCatalog())
                        ->modalHeading(__('academic.curriculum_management.courses.modals.edit_course_type.heading'))
                        ->modalSubmitActionLabel(__('academic.curriculum_management.courses.modals.edit_course_type.submit'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                        ->modalCancelActionLabel(__('academic.curriculum_management.courses.modals.edit_course_type.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                        ->schema([
                            Select::make('course_type_id')
                                ->label(__('academic.curriculum_management.courses.fields.course_type'))
                                ->options(static fn (): array => app(CourseCatalogService::class)->getCourseTypeOptions())
                                ->placeholder(__('academic.curriculum_management.courses.placeholders.select_course_type'))
                                ->searchable()
                                ->native(false)
                                ->required(),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records, array $data): void {
                            $updated = app(CourseCatalogService::class)->bulkUpdateCourseType(
                                $records,
                                (int) $data['course_type_id'],
                            );

                            Notification::make()
                                ->success()
                                ->title(__('academic.curriculum_management.courses.notifications.course_type_updated', [
                                    'count' => $updated,
                                ]))
                                ->send();
                        }),
                    // TODO (Deferred): Add DeleteBulkAction in the next prompt alongside row DeleteAction.
                ])
                    ->label(__('academic.curriculum_management.courses.actions.group_aksi'))
                    ->color('warning')
                    ->icon(Heroicon::OutlinedCog6Tooth),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.courses.empty.table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            // TODO (Deferred): Add 'create', 'view', and 'edit' pages for data_matakuliah.
        ];
    }
}
