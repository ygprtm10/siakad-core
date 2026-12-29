<?php

namespace App\Filament\Academic\Resources\StudentViolationTypes;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentViolationTypes\Pages\ListStudentViolationTypes;
use App\Models\StudentAffairs\StudentViolationType;
use App\Models\User;
use App\Services\Academic\StudentViolationService;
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
 * 1st submenu under SIM Akademik Kemahasiswaan > Pelanggaran:
 * Jenis Pelanggaran (slug: ms-jenispelanggaran, sort: 1).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class StudentViolationTypeResource extends Resource
{
    protected static ?string $model = StudentViolationType::class;

    protected static ?string $slug = 'ms-jenispelanggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.pelanggaran';
    }

    public static function getNavigationLabel(): string
    {
        return __('student_violation.types.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_violation.types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_violation.types.plural_label');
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
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    /**
     * @return Builder<StudentViolationType>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->orderBy('min_point')
            ->orderBy('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label(__('student_violation.types.fields.name'))
                    ->required()
                    ->maxLength(150)
                    ->unique(table: StudentViolationType::class, column: 'name', ignoreRecord: true),

                TextInput::make('min_point')
                    ->label(__('student_violation.types.fields.min_point'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->required(),

                TextInput::make('max_point')
                    ->label(__('student_violation.types.fields.max_point'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->gte('min_point')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('min_point', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('student_violation.types.search_placeholder'))
            ->recordActionsColumnLabel(__('student_violation.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('student_violation.types.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('min_point')
                    ->label(__('student_violation.types.columns.min_point'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('max_point')
                    ->label(__('student_violation.types.columns.max_point'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('student_violation.actions.edit'))
                    ->visible(static fn (StudentViolationType $record): bool => self::canEdit($record))
                    ->modalHeading(__('student_violation.types.modals.edit_heading'))
                    ->modalWidth('md')
                    ->modalSubmitActionLabel(__('student_violation.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('student_violation.actions.cancel'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['name'] = trim((string) ($data['name'] ?? ''));

                        return $data;
                    })
                    ->successNotificationTitle(__('student_violation.types.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('student_violation.actions.delete'))
                    ->visible(static fn (StudentViolationType $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_violation.types.modals.delete_heading'))
                    ->modalDescription(__('student_violation.types.modals.delete_description'))
                    ->modalCancelActionLabel(__('student_violation.actions.cancel'))
                    ->action(static function (StudentViolationType $record): void {
                        abort_unless(self::canDelete($record), 403);

                        try {
                            app(StudentViolationService::class)->deleteViolationType($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('student_violation.types.validation.in_use'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('student_violation.types.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->toolbarActions([])
            ->emptyStateHeading(__('student_violation.types.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentViolationTypes::route('/'),
        ];
    }
}
