<?php

namespace App\Filament\Academic\Resources\StudentActivityRanks;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentActivityRanks\Pages\ListStudentActivityRanks;
use App\Models\StudentAffairs\StudentActivityRank;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 7th submenu under SIM Akademik Kemahasiswaan > Aktivitas:
 * Peringkat Aktivitas (slug: ms-peringkatmhs, sort: 7, heading: Peringkat).
 *
 * System default ranks (codes 1, 2, 3 with is_system_default = true) are strictly protected:
 * Edit & Delete actions are hidden in the table and guarded server-side.
 */
class StudentActivityRankResource extends Resource
{
    protected static ?string $model = StudentActivityRank::class;

    protected static ?string $slug = 'ms-peringkatmhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 7;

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
        return __('student_activity.ranks.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_activity.ranks.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_activity.ranks.plural_label');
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

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage()
            && $record instanceof StudentActivityRank
            && ! (bool) $record->is_system_default;
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage()
            && $record instanceof StudentActivityRank
            && ! (bool) $record->is_system_default;
    }

    /**
     * @return Builder<StudentActivityRank>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('code')
                    ->label(__('student_activity.ranks.fields.code'))
                    ->required()
                    ->maxLength(10)
                    ->unique(table: StudentActivityRank::class, column: 'code', ignoreRecord: true),

                TextInput::make('name')
                    ->label(__('student_activity.ranks.fields.name'))
                    ->required()
                    ->maxLength(100),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('student_activity.ranks.search_placeholder'))
            ->recordActionsColumnLabel(__('student_activity.columns.actions'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('student_activity.ranks.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('student_activity.ranks.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('student_activity.actions.edit'))
                    ->visible(static fn (StudentActivityRank $record): bool => self::canEdit($record))
                    ->modalHeading(__('student_activity.ranks.modals.edit_heading'))
                    ->modalWidth('md')
                    ->modalSubmitActionLabel(__('student_activity.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                    ->before(static function (StudentActivityRank $record, EditAction $action): void {
                        if ((bool) $record->is_system_default) {
                            Notification::make()
                                ->danger()
                                ->title(__('student_activity.ranks.validation.system_default_protected'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->mutateDataUsing(static function (array $data): array {
                        $data['code'] = trim((string) ($data['code'] ?? ''));
                        $data['name'] = trim((string) ($data['name'] ?? ''));
                        $data['is_system_default'] = false;

                        return $data;
                    })
                    ->successNotificationTitle(__('student_activity.ranks.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('student_activity.actions.delete'))
                    ->visible(static fn (StudentActivityRank $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_activity.ranks.modals.delete_heading'))
                    ->modalDescription(__('student_activity.ranks.modals.delete_description'))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                    ->action(static function (StudentActivityRank $record): void {
                        abort_unless(self::canDelete($record), 403);

                        try {
                            app(StudentActivityService::class)->deleteRank($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('student_activity.ranks.validation.system_default_protected'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('student_activity.ranks.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->toolbarActions([])
            ->emptyStateHeading(__('student_activity.ranks.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentActivityRanks::route('/'),
        ];
    }
}
