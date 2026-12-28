<?php

namespace App\Filament\Academic\Resources\StudentActivityDocumentTypes;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentActivityDocumentTypes\Pages\ListStudentActivityDocumentTypes;
use App\Models\StudentAffairs\StudentActivityDocumentType;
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
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 8th submenu under SIM Akademik Kemahasiswaan > Aktivitas:
 * Jenis Dokumen Pendukung (slug: ms-jenisdokumenaktivitasmhs, sort: 8, heading: Jenis Dokumen).
 */
class StudentActivityDocumentTypeResource extends Resource
{
    protected static ?string $model = StudentActivityDocumentType::class;

    protected static ?string $slug = 'ms-jenisdokumenaktivitasmhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 8;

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
        return __('student_activity.document_types.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_activity.document_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_activity.document_types.plural_label');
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
     * @return Builder<StudentActivityDocumentType>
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
                TextInput::make('name')
                    ->label(__('student_activity.document_types.fields.name'))
                    ->required()
                    ->maxLength(150),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('student_activity.document_types.search_placeholder'))
            ->recordActionsColumnLabel(__('student_activity.columns.actions'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('student_activity.document_types.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->width('4.5rem')
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('student_activity.document_types.columns.name'))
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
                    ->visible(static fn (StudentActivityDocumentType $record): bool => self::canEdit($record))
                    ->modalHeading(__('student_activity.document_types.modals.edit_heading'))
                    ->modalWidth('md')
                    ->modalSubmitActionLabel(__('student_activity.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['name'] = trim((string) ($data['name'] ?? ''));

                        return $data;
                    })
                    ->successNotificationTitle(__('student_activity.document_types.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('student_activity.actions.delete'))
                    ->visible(static fn (StudentActivityDocumentType $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_activity.document_types.modals.delete_heading'))
                    ->modalDescription(__('student_activity.document_types.modals.delete_description'))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                    ->action(static function (StudentActivityDocumentType $record): void {
                        abort_unless(self::canDelete($record), 403);

                        try {
                            app(StudentActivityService::class)->deleteDocumentType($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('student_activity.document_types.validation.in_use'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('student_activity.document_types.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->toolbarActions([])
            ->emptyStateHeading(__('student_activity.document_types.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentActivityDocumentTypes::route('/'),
        ];
    }
}
