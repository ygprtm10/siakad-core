<?php

namespace App\Filament\Academic\Resources\MandatoryElectiveCourseGroups;

use App\Filament\Academic\Resources\MandatoryElectiveCourseGroups\Pages\ListMandatoryElectiveCourseGroups;
use App\Models\Academic\CurriculumMandatoryElectiveGroup;
use App\Services\Academic\MandatoryElectiveCourseGroupService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Manajemen Kurikulum >
 * Set Grup MK Wajib Pilihan (SEVIMA set_grupmk).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern without a Filament Cluster.
 */
class MandatoryElectiveCourseGroupResource extends Resource
{
    protected static ?string $model = CurriculumMandatoryElectiveGroup::class;

    protected static ?string $slug = 'set-grupmk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 5;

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
        return __('academic.curriculum_management.mandatory_elective_groups.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.curriculum_management.mandatory_elective_groups.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.curriculum_management.mandatory_elective_groups.plural_label');
    }

    /**
     * Build the modal form schema shared by Create (+ Tambah) and Edit actions.
     *
     * @return array<int, Select>
     */
    public static function buildModalFormComponents(
        ?string $defaultCurriculumYear = null,
        ?int $defaultCourseGroupId = null,
        ?int $ignoreId = null,
    ): array {
        return [
            Select::make('curriculum_year')
                ->label(__('academic.curriculum_management.mandatory_elective_groups.fields.curriculum_year'))
                ->options(static fn (): array => app(MandatoryElectiveCourseGroupService::class)->getCurriculumYearOptions())
                ->default(static fn (): ?string => $defaultCurriculumYear
                    ?: app(MandatoryElectiveCourseGroupService::class)->resolveDefaultCurriculumYear())
                ->placeholder(__('academic.curriculum_management.mandatory_elective_groups.placeholders.curriculum_year'))
                ->searchable()
                ->native(false)
                ->live()
                ->afterStateUpdated(static function (Set $set): void {
                    $set('course_id', null);
                })
                ->required(),

            Select::make('course_group_id')
                ->label(__('academic.curriculum_management.mandatory_elective_groups.fields.course_group'))
                ->options(static fn (): array => app(MandatoryElectiveCourseGroupService::class)->getCourseGroupOptions())
                ->default($defaultCourseGroupId)
                ->placeholder(__('academic.curriculum_management.mandatory_elective_groups.placeholders.course_group'))
                ->searchable()
                ->native(false)
                ->required(),

            Select::make('course_id')
                ->label(__('academic.curriculum_management.mandatory_elective_groups.fields.course'))
                ->options(static fn (Get $get): array => app(MandatoryElectiveCourseGroupService::class)
                    ->getCourseOptionsForCurriculumYear(
                        is_scalar($get('curriculum_year')) ? (string) $get('curriculum_year') : null,
                    ))
                ->placeholder(__('academic.curriculum_management.mandatory_elective_groups.placeholders.course'))
                ->searchable()
                ->native(false)
                ->required()
                ->rule(static function (Get $get) use ($ignoreId): Closure {
                    return static function (string $attribute, mixed $value, Closure $fail) use ($get, $ignoreId): void {
                        $year = is_scalar($get('curriculum_year')) ? trim((string) $get('curriculum_year')) : '';
                        $groupId = is_numeric($get('course_group_id')) ? (int) $get('course_group_id') : 0;
                        $courseId = is_numeric($value) ? (int) $value : 0;

                        if ($year === '' || $groupId <= 0 || $courseId <= 0) {
                            return;
                        }

                        if (app(MandatoryElectiveCourseGroupService::class)->isDuplicateMapping($year, $groupId, $courseId, $ignoreId)) {
                            $fail(__('academic.curriculum_management.mandatory_elective_groups.validation.duplicate_mapping'));
                        }
                    };
                }),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::buildModalFormComponents());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with([
                    'courseGroup',
                    'course' => static fn ($courseQuery) => $courseQuery->withoutUnitScope(),
                ])
                ->select('curriculum_mandatory_elective_groups.*')
                ->selectSub(
                    DB::table('ref_required_elective_groups')
                        ->select('name')
                        ->whereColumn('ref_required_elective_groups.id', 'curriculum_mandatory_elective_groups.course_group_id')
                        ->limit(1),
                    'course_group_name_sort',
                )
                ->selectSub(
                    DB::table('academic_courses')
                        ->select('code')
                        ->whereColumn('academic_courses.id', 'curriculum_mandatory_elective_groups.course_id')
                        ->limit(1),
                    'course_code_sort',
                ))
            ->defaultSort(static fn (Builder $query): Builder => $query
                ->orderBy('course_group_name_sort')
                ->orderBy('course_code_sort'))
            ->columns([
                TextColumn::make('courseGroup.name')
                    ->label(__('academic.curriculum_management.mandatory_elective_groups.columns.course_group'))
                    ->searchable()
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('course_group_name_sort', $direction),
                    ),

                TextColumn::make('course_display_label')
                    ->label(__('academic.curriculum_management.mandatory_elective_groups.columns.course'))
                    ->wrap()
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'course',
                            static fn (Builder $courseQuery): Builder => $courseQuery
                                ->withoutUnitScope()
                                ->where('code', 'like', '%'.$search.'%')
                                ->orWhere('name', 'like', '%'.$search.'%'),
                        ),
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('course_code_sort', $direction),
                    ),
            ])
            ->filters([
                SelectFilter::make('curriculum_year')
                    ->label(__('academic.curriculum_management.mandatory_elective_groups.filters.curriculum_year'))
                    ->options(static fn (): array => app(MandatoryElectiveCourseGroupService::class)->getCurriculumYearOptions())
                    ->default(static fn (): ?string => app(MandatoryElectiveCourseGroupService::class)->resolveDefaultCurriculumYear())
                    ->placeholder(__('academic.curriculum_management.mandatory_elective_groups.placeholders.all_curriculum_years'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('course_group_id')
                    ->label(__('academic.curriculum_management.mandatory_elective_groups.filters.course_group'))
                    ->options(static fn (): array => app(MandatoryElectiveCourseGroupService::class)->getCourseGroupOptions())
                    ->placeholder(__('academic.curriculum_management.mandatory_elective_groups.placeholders.all_course_groups'))
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.mandatory_elective_groups.actions.edit'))
                    ->tooltip(__('academic.curriculum_management.mandatory_elective_groups.actions.edit'))
                    ->color('warning')
                    ->modalHeading(__('academic.curriculum_management.mandatory_elective_groups.modals.edit_heading'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.mandatory_elective_groups.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.mandatory_elective_groups.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->schema(static fn (CurriculumMandatoryElectiveGroup $record): array => self::buildModalFormComponents(
                        defaultCurriculumYear: (string) $record->curriculum_year,
                        defaultCourseGroupId: (int) $record->course_group_id,
                        ignoreId: (int) $record->getKey(),
                    ))
                    ->using(static function (
                        CurriculumMandatoryElectiveGroup $record,
                        array $data,
                        MandatoryElectiveCourseGroupService $service,
                    ): CurriculumMandatoryElectiveGroup {
                        try {
                            return $service->updateMapping($record, $data);
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->danger()
                                ->title($exception->getMessage())
                                ->send();

                            throw $exception;
                        }
                    })
                    ->successNotificationTitle(__('academic.curriculum_management.mandatory_elective_groups.notifications.updated')),

                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.mandatory_elective_groups.actions.delete'))
                    ->tooltip(__('academic.curriculum_management.mandatory_elective_groups.actions.delete'))
                    ->color('danger')
                    ->modalHeading(__('academic.curriculum_management.mandatory_elective_groups.modals.delete_heading'))
                    ->modalDescription(__('academic.curriculum_management.mandatory_elective_groups.modals.delete_description'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.mandatory_elective_groups.actions.delete'))
                    ->using(static function (
                        CurriculumMandatoryElectiveGroup $record,
                        MandatoryElectiveCourseGroupService $service,
                    ): bool {
                        $service->deleteMapping($record);

                        return true;
                    })
                    ->successNotificationTitle(__('academic.curriculum_management.mandatory_elective_groups.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.mandatory_elective_groups.empty.heading'))
            ->emptyStateDescription(null);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMandatoryElectiveCourseGroups::route('/'),
        ];
    }
}
