<?php

namespace App\Filament\Academic\Resources\GradeWhitenings;

use App\Filament\Academic\Resources\GradeWhitenings\Pages\ListGradeWhitenings;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassLecturer;
use App\Services\Academic\GradeWhiteningService;
use App\Services\Academic\LectureClassGradingService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Data Kelas > Pemutihan Nilai
 * (SEVIMA set-pemutihannilai). Uses the locked $navigationParentItem nested sidebar pattern
 * under 'Data Kelas' (no Filament Cluster) with two toolbar BulkActions (Set Nilai &
 * Set Nilai Komponen) using the zero-recursion scalar ID pattern.
 */
class GradeWhiteningResource extends Resource
{
    protected static ?string $model = LectureClass::class;

    protected static ?string $slug = 'set-pemutihannilai';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.class_data.parent_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.grade_whitening.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.class_data.grade_whitening.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.class_data.grade_whitening.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        return LectureClassResource::canViewAny();
    }

    public static function canWhiten(): bool
    {
        return LectureClassResource::canCreate();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with([
                    'course.courseType',
                    'studyProgram',
                    'lecturers.employee',
                ])
                ->withCount('enrollments'))
            ->defaultSort('id', 'desc')
            ->selectable()
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('academic.class_data.grade_whitening.columns.curriculum'))
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('course_display')
                    ->label(__('academic.class_data.grade_whitening.columns.course'))
                    ->state(static fn (LectureClass $record): string => $record->course_display_label)
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->where(static function (Builder $subQuery) use ($like): void {
                                $subQuery->where('lecture_classes.name', 'like', $like)
                                    ->orWhereHas('course', static function (Builder $courseQuery) use ($like): void {
                                        $courseQuery->withoutUnitScope()
                                            ->where('code', 'like', $like)
                                            ->orWhere('name', 'like', $like);
                                    });
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.class_data.grade_whitening.columns.study_program'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('name')
                    ->label(__('academic.class_data.grade_whitening.columns.class_name'))
                    ->weight(FontWeight::SemiBold)
                    ->alignCenter()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('lecturers_display')
                    ->label(__('academic.class_data.grade_whitening.columns.lecturers'))
                    ->state(static function (LectureClass $record): array {
                        return $record->lecturers
                            ->map(static fn (LectureClassLecturer $item): ?string => $item->employee?->full_name_with_titles)
                            ->filter(static fn (?string $name): bool => filled($name))
                            ->values()
                            ->all();
                    })
                    ->listWithLineBreaks()
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('enrollments_count')
                    ->label(__('academic.class_data.grade_whitening.columns.participants'))
                    ->state(static fn (LectureClass $record): int => (int) ($record->enrollments_count > 0 ? $record->enrollments_count : $record->enrolled_count))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('default_grade')
                    ->label(__('academic.class_data.grade_whitening.columns.default_grade'))
                    ->state(static function (LectureClass $record): ?string {
                        $default = app(LectureClassGradingService::class)->resolveDefaultGradeScale($record);

                        return $default !== null ? (string) $default['grade'] : null;
                    })
                    ->badge()
                    ->weight(FontWeight::Bold)
                    ->color('info')
                    ->alignCenter()
                    ->placeholder(''),

                TextColumn::make('is_grade_locked')
                    ->label(__('academic.class_data.grade_whitening.columns.grade_locked'))
                    ->badge()
                    ->alignCenter()
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('academic.class_data.lecture_classes.grade_lock_status.locked')
                        : __('academic.class_data.lecture_classes.grade_lock_status.unlocked'))
                    ->color(static fn (bool $state): string => $state ? 'success' : 'danger')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.class_data.grade_whitening.filters.academic_period'))
                    ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(LectureClassService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('prodi_pengampu')
                    ->label(__('academic.class_data.grade_whitening.filters.study_program'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->default(static fn (): ?string => app(LectureClassService::class)->resolveDefaultProdiFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(LectureClassService::class)->applyProdiPengampuFilter($query, $unitKey);
                    }),

                SelectFilter::make('status_kelas')
                    ->label(__('academic.class_data.grade_whitening.filters.class_status'))
                    ->options(static fn (): array => GradeWhiteningService::statusFilterOptions())
                    ->placeholder(__('academic.class_data.grade_whitening.placeholders.all_classes'))
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $status = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(GradeWhiteningService::class)->applyStatusFilter($query, $status);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                Action::make('viewGrades')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.grade_whitening.actions.detail'))
                    ->tooltip(__('academic.class_data.grade_whitening.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (LectureClass $record): string => LectureClassResource::getUrl('grades', ['record' => $record]))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                self::makeSetFinalGradeBulkAction(),
                self::makeSetComponentScoreBulkAction(),
            ])
            ->emptyStateHeading(__('academic.class_data.grade_whitening.empty.table'));
    }

    /**
     * Build the "Set Nilai" BulkAction (Pemutihan Nilai Akhir Mahasiswa) using the
     * zero-recursion scalar ID pattern.
     */
    protected static function makeSetFinalGradeBulkAction(): BulkAction
    {
        return BulkAction::make('setDefaultFinalGrades')
            ->label(static fn (): string => __('academic.class_data.grade_whitening.actions.set_grade'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('primary')
            ->visible(static fn (): bool => self::canWhiten())
            ->modalHeading(static fn (): string => __('academic.class_data.grade_whitening.modals.final.heading'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel(static fn (): string => __('academic.class_data.grade_whitening.actions.set_grade'))
            ->modalSubmitAction(static fn (Action $action): Action => $action
                ->color('success')
                ->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(static fn (): string => __('academic.class_data.grade_whitening.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('gray'))
            ->fillForm(static fn (Collection $records): array => [
                'selected_class_ids' => $records
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->values()
                    ->all(),
                'overwrite_all' => false,
            ])
            ->schema([
                Hidden::make('selected_class_ids'),

                SchemaView::make('filament.academic.components.grade-whitening-final-notice'),

                Checkbox::make('overwrite_all')
                    ->label(static fn (): string => __('academic.class_data.grade_whitening.modals.final.overwrite_all'))
                    ->default(false),
            ])
            ->action(static function (Collection $records, array $data): void {
                $result = app(GradeWhiteningService::class)->applyDefaultFinalGrades(
                    classes: $records,
                    overwriteAll: (bool) ($data['overwrite_all'] ?? false),
                    userId: auth()->id(),
                );

                $hasSkipped = $result['skipped_thesis'] > 0 || $result['skipped_no_default'] > 0;

                Notification::make()
                    ->color($result['processed'] === 0 ? 'warning' : ($hasSkipped ? 'warning' : 'success'))
                    ->title(__('academic.class_data.grade_whitening.notifications.final_result', $result))
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Build the "Set Nilai Komponen" BulkAction (Pemutihan Nilai Mahasiswa Per Komponen)
     * using the zero-recursion scalar ID pattern.
     */
    protected static function makeSetComponentScoreBulkAction(): BulkAction
    {
        return BulkAction::make('setDefaultComponentScores')
            ->label(static fn (): string => __('academic.class_data.grade_whitening.actions.set_component_grade'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('success')
            ->visible(static fn (): bool => self::canWhiten())
            ->modalHeading(static fn (): string => __('academic.class_data.grade_whitening.modals.component.heading'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel(static fn (): string => __('academic.class_data.grade_whitening.actions.set_component_grade'))
            ->modalSubmitAction(static fn (Action $action): Action => $action
                ->color('success')
                ->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(static fn (): string => __('academic.class_data.grade_whitening.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('gray'))
            ->fillForm(static fn (Collection $records): array => [
                'selected_class_ids' => $records
                    ->pluck('id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->values()
                    ->all(),
            ])
            ->schema([
                Hidden::make('selected_class_ids'),

                SchemaView::make('filament.academic.components.grade-whitening-component-notice'),
            ])
            ->action(static function (Collection $records): void {
                $result = app(GradeWhiteningService::class)->applyDefaultComponentScores(
                    classes: $records,
                    userId: auth()->id(),
                );

                Notification::make()
                    ->color(($result['processed'] === 0 || $result['skipped_thesis'] > 0) ? 'warning' : 'success')
                    ->title(__('academic.class_data.grade_whitening.notifications.component_result', $result))
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradeWhitenings::route('/'),
        ];
    }
}
