<?php

namespace App\Filament\Academic\Resources\StudentViolationGroups;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentViolationGroups\Pages\ListStudentViolationGroups;
use App\Models\StudentAffairs\StudentViolationGroup;
use App\Models\User;
use App\Services\Academic\StudentViolationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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
 * 2nd submenu under SIM Akademik Kemahasiswaan > Pelanggaran:
 * Kelompok Pelanggaran (slug: ms-kelompokpelanggaran, sort: 2).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class StudentViolationGroupResource extends Resource
{
    protected static ?string $model = StudentViolationGroup::class;

    protected static ?string $slug = 'ms-kelompokpelanggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 2;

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
        return __('student_violation.groups.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_violation.groups.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_violation.groups.plural_label');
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
     * @return Builder<StudentViolationGroup>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['violationType', 'educationLevel'])
            ->orderBy('student_violation_type_id')
            ->orderBy('points')
            ->orderBy('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Select::make('student_violation_type_id')
                    ->label(__('student_violation.groups.fields.violation_type'))
                    ->placeholder(__('student_violation.groups.fields.violation_type_placeholder'))
                    ->options(static fn (): array => app(StudentViolationService::class)->getViolationTypeOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('education_level_id')
                    ->label(__('student_violation.groups.fields.education_level'))
                    ->placeholder(__('student_violation.groups.fields.education_level_placeholder'))
                    ->options(static fn (): array => app(StudentViolationService::class)->getEducationLevelOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                TextInput::make('name')
                    ->label(__('student_violation.groups.fields.name'))
                    ->required()
                    ->maxLength(255),

                TextInput::make('points')
                    ->label(__('student_violation.groups.fields.points'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('points', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('student_violation.groups.search_placeholder'))
            ->recordActionsColumnLabel(__('student_violation.columns.actions'))
            ->columns([
                TextColumn::make('violationType.name')
                    ->label(__('student_violation.groups.columns.violation_type'))
                    ->badge()
                    ->color('warning')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('education_level_display')
                    ->label(__('student_violation.groups.columns.education_level'))
                    ->state(static fn (StudentViolationGroup $record): string => $record->educationLevel !== null
                        ? sprintf('%s - %s', (string) $record->educationLevel->code, (string) $record->educationLevel->name)
                        : '-')
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('student_violation.groups.columns.name'))
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('points')
                    ->label(__('student_violation.groups.columns.points'))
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
                    ->visible(static fn (StudentViolationGroup $record): bool => self::canEdit($record))
                    ->modalHeading(__('student_violation.groups.modals.edit_heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('student_violation.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('student_violation.actions.cancel'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['name'] = trim((string) ($data['name'] ?? ''));

                        return $data;
                    })
                    ->successNotificationTitle(__('student_violation.groups.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('student_violation.actions.delete'))
                    ->visible(static fn (StudentViolationGroup $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_violation.groups.modals.delete_heading'))
                    ->modalDescription(__('student_violation.groups.modals.delete_description'))
                    ->modalCancelActionLabel(__('student_violation.actions.cancel'))
                    ->action(static function (StudentViolationGroup $record): void {
                        abort_unless(self::canDelete($record), 403);

                        try {
                            app(StudentViolationService::class)->deleteViolationGroup($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('student_violation.groups.validation.in_use'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('student_violation.groups.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->toolbarActions([])
            ->emptyStateHeading(__('student_violation.groups.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentViolationGroups::route('/'),
        ];
    }
}
