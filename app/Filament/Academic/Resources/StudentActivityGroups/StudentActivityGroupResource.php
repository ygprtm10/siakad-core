<?php

namespace App\Filament\Academic\Resources\StudentActivityGroups;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentActivityGroups\Pages\CreateStudentActivityGroup;
use App\Filament\Academic\Resources\StudentActivityGroups\Pages\EditStudentActivityGroup;
use App\Filament\Academic\Resources\StudentActivityGroups\Pages\ListStudentActivityGroups;
use App\Filament\Academic\Resources\StudentActivityGroups\Pages\ViewStudentActivityGroup;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 2nd submenu under SIM Akademik Kemahasiswaan > Aktivitas:
 * Kelompok Aktivitas (slug: list-kelompokaktivitasmhs, sort: 2).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class StudentActivityGroupResource extends Resource
{
    protected static ?string $model = StudentActivityGroup::class;

    protected static ?string $slug = 'list-kelompokaktivitasmhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.aktivitas';
    }

    public static function getNavigationLabel(): string
    {
        return __('student_activity.groups.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_activity.groups.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_activity.groups.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    /**
     * @return Builder<StudentActivityGroup>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['activityType', 'parent']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('student_activity.groups.detail_heading'))
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->columns(2)
                    ->schema([
                        Select::make('activity_type_code')
                            ->label(__('student_activity.groups.fields.activity_type'))
                            ->options(static fn (): array => app(StudentActivityService::class)->getActivityTypeOptions())
                            ->live()
                            ->afterStateUpdated(static function (Set $set, ?string $state, Get $get): void {
                                $parentId = $get('parent_id');
                                if (! is_numeric($parentId) || (int) $parentId <= 0) {
                                    return;
                                }

                                $parentType = StudentActivityGroup::query()
                                    ->whereKey((int) $parentId)
                                    ->value('activity_type_code');

                                if ($parentType !== $state) {
                                    $set('parent_id', null);
                                }
                            })
                            ->native(false)
                            ->required(),

                        Select::make('parent_id')
                            ->label(__('student_activity.groups.fields.parent'))
                            ->placeholder(__('student_activity.groups.fields.parent_placeholder'))
                            ->options(static fn (Get $get, ?StudentActivityGroup $record): array => app(StudentActivityService::class)
                                ->getGroupParentOptions($get('activity_type_code'), $record))
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        TextInput::make('name')
                            ->label(__('student_activity.groups.fields.name'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('name_en')
                            ->label(__('student_activity.groups.fields.name_en'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('points')
                            ->label(__('student_activity.groups.fields.points'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->nullable(),

                        Checkbox::make('is_active')
                            ->label(__('student_activity.groups.fields.is_active'))
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('student_activity.groups.detail_heading'))
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('activityType.name')
                            ->label(__('student_activity.groups.fields.activity_type'))
                            ->formatStateUsing(static fn (?string $state, StudentActivityGroup $record): string => sprintf(
                                '[%s] %s',
                                (string) $record->activity_type_code,
                                (string) ($state ?? $record->activity_type_code),
                            ))
                            ->weight(FontWeight::SemiBold),

                        TextEntry::make('parent.name')
                            ->label(__('student_activity.groups.fields.parent'))
                            ->placeholder('-'),

                        TextEntry::make('name')
                            ->label(__('student_activity.groups.fields.name'))
                            ->weight(FontWeight::SemiBold),

                        TextEntry::make('name_en')
                            ->label(__('student_activity.groups.fields.name_en'))
                            ->placeholder('-'),

                        TextEntry::make('points')
                            ->label(__('student_activity.groups.fields.points'))
                            ->numeric()
                            ->placeholder('-'),

                        IconEntry::make('is_active')
                            ->label(__('student_activity.groups.fields.is_active'))
                            ->boolean(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->selectable()
            ->reorderable('sort_order')
            ->defaultSort('sort_order', 'asc')
            ->searchPlaceholder(__('student_activity.groups.search_placeholder'))
            ->recordActionsColumnLabel(__('student_activity.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('student_activity.groups.columns.name'))
                    ->formatStateUsing(static fn (StudentActivityGroup $record): string => $record->indented_name)
                    ->weight(static fn (StudentActivityGroup $record): FontWeight => (int) $record->depth === 0
                        ? FontWeight::SemiBold
                        : FontWeight::Normal)
                    ->extraAttributes(static fn (StudentActivityGroup $record): array => (int) $record->depth > 0
                        ? ['style' => sprintf('padding-left: %srem;', number_format(((int) $record->depth) * 1.15, 2, '.', ''))]
                        : [])
                    ->searchable()
                    ->wrap(),

                TextColumn::make('name_en')
                    ->label(__('student_activity.groups.columns.name_en'))
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('activityType.name')
                    ->label(__('student_activity.groups.columns.activity_type'))
                    ->state(static fn (StudentActivityGroup $record): string => (string) ($record->activityType?->name ?? $record->activity_type_code))
                    ->badge()
                    ->color(static fn (StudentActivityGroup $record): string => match ($record->activity_type_code) {
                        'K' => 'warning',
                        'PKM' => 'success',
                        default => 'info',
                    }),

                TextColumn::make('points')
                    ->label(__('student_activity.groups.columns.points'))
                    ->numeric()
                    ->placeholder('-')
                    ->alignCenter()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label(__('student_activity.groups.columns.is_active'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('activity_type_code')
                    ->label(__('student_activity.groups.filters.activity_type'))
                    ->placeholder(__('student_activity.groups.filters.all_activity_types'))
                    ->options(static fn (): array => app(StudentActivityService::class)->getActivityTypeOptions())
                    ->native(false),

                SelectFilter::make('is_active')
                    ->label(__('student_activity.groups.filters.status'))
                    ->placeholder(__('student_activity.groups.filters.all_statuses'))
                    ->options([
                        '1' => __('student_activity.boolean_statuses.active'),
                        '0' => __('student_activity.boolean_statuses.inactive'),
                    ])
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->toolbarActions([
                BulkAction::make('bulkDelete')
                    ->label(__('student_activity.actions.delete'))
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_activity.groups.modals.bulk_delete.heading'))
                    ->modalDescription(__('student_activity.groups.modals.bulk_delete.description'))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $service = app(StudentActivityService::class);
                        $deleted = 0;
                        $skipped = 0;

                        // Delete deepest groups first so parent + child selected together delete cleanly
                        $ordered = $records
                            ->filter(static fn (mixed $record): bool => $record instanceof StudentActivityGroup)
                            ->sortByDesc(static fn (StudentActivityGroup $record): int => (int) $record->depth);

                        foreach ($ordered as $record) {
                            try {
                                $service->deleteGroup($record);
                                $deleted++;
                            } catch (ValidationException) {
                                $skipped++;
                            }
                        }

                        $notification = Notification::make()
                            ->color($deleted > 0 ? ($skipped > 0 ? 'warning' : 'success') : 'danger')
                            ->title(__('student_activity.groups.notifications.bulk_deleted', ['deleted' => $deleted]));

                        if ($skipped > 0) {
                            $notification->body(__('student_activity.groups.notifications.bulk_deleted_skipped', ['skipped' => $skipped]));
                        }

                        $notification->send();
                    }),
            ])
            ->recordActions([
                Action::make('moveUp')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-chevron-up')
                    ->tooltip(__('student_activity.actions.move_up'))
                    ->visible(static fn (): bool => self::canManage())
                    ->action(static function (StudentActivityGroup $record): void {
                        abort_unless(self::canManage(), 403);

                        $moved = app(StudentActivityService::class)->moveGroupSibling($record, 'up');

                        Notification::make()
                            ->color($moved ? 'success' : 'warning')
                            ->title($moved
                                ? __('student_activity.groups.notifications.moved_up')
                                : __('student_activity.groups.notifications.cannot_move'))
                            ->send();
                    }),

                Action::make('moveDown')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-chevron-down')
                    ->tooltip(__('student_activity.actions.move_down'))
                    ->visible(static fn (): bool => self::canManage())
                    ->action(static function (StudentActivityGroup $record): void {
                        abort_unless(self::canManage(), 403);

                        $moved = app(StudentActivityService::class)->moveGroupSibling($record, 'down');

                        Notification::make()
                            ->color($moved ? 'success' : 'warning')
                            ->title($moved
                                ? __('student_activity.groups.notifications.moved_down')
                                : __('student_activity.groups.notifications.cannot_move'))
                            ->send();
                    }),

                Action::make('addSubGroup')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('primary')
                    ->icon('heroicon-m-plus')
                    ->tooltip(__('student_activity.actions.add_sub_group'))
                    ->visible(static fn (): bool => self::canCreate())
                    ->url(static fn (StudentActivityGroup $record): string => self::getUrl(
                        'create',
                        [
                            'parent_id' => $record->getKey(),
                            'activity_type_code' => $record->activity_type_code,
                        ],
                        panel: 'academic',
                    )),

                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('student_activity.actions.detail'))
                    ->url(static fn (StudentActivityGroup $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('student_activity.actions.delete'))
                    ->visible(static fn (StudentActivityGroup $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_activity.groups.modals.delete.heading'))
                    ->modalDescription(__('student_activity.groups.modals.delete.description'))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                    ->action(static function (StudentActivityGroup $record): void {
                        abort_unless(self::canDelete($record), 403);

                        try {
                            app(StudentActivityService::class)->deleteGroup($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('student_activity.groups.validation.has_children'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('student_activity.groups.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('student_activity.groups.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentActivityGroups::route('/'),
            'create' => CreateStudentActivityGroup::route('/tambah'),
            'view' => ViewStudentActivityGroup::route('/{record}'),
            'edit' => EditStudentActivityGroup::route('/{record}/edit'),
        ];
    }
}
