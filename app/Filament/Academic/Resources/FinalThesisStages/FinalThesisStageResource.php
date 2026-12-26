<?php

namespace App\Filament\Academic\Resources\FinalThesisStages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalThesisStages\Pages\ManageFinalThesisStages;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\FinalThesisStage;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 modal-driven CRUD resource for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Tahap Tugas Akhir (slug: ms-reftahapskripsi).
 */
class FinalThesisStageResource extends Resource
{
    protected static ?string $model = FinalThesisStage::class;

    protected static ?string $slug = 'ms-reftahapskripsi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_tugas_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stages.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.final_theses.stages.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.final_theses.stages.plural_label');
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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label(__('academic.final_theses.stages.fields.name'))
                    ->maxLength(150)
                    ->unique(
                        table: FinalThesisStage::class,
                        column: 'name',
                        ignoreRecord: true,
                    )
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->recordActionsColumnLabel(__('academic.final_theses.stages.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.final_theses.stages.columns.name'))
                    ->sortable()
                    ->searchable()
                    ->wrap(),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.final_theses.stages.actions.edit'))
                    ->label(__('academic.final_theses.stages.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(static fn (FinalThesisStage $record): bool => self::canEdit($record))
                    ->modalHeading(__('academic.final_theses.stages.modals.edit_heading'))
                    ->modalWidth('md')
                    ->successNotificationTitle(__('academic.final_theses.stages.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.final_theses.stages.actions.delete'))
                    ->label(__('academic.final_theses.stages.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(static fn (FinalThesisStage $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->modalHeading(__('academic.final_theses.stages.modals.delete_heading'))
                    ->modalDescription(__('academic.final_theses.stages.modals.delete_description'))
                    ->before(static function (FinalThesisStage $record, DeleteAction $action): void {
                        if ($record->ruleItems()->exists()) {
                            Notification::make()
                                ->warning()
                                ->title(__('academic.final_theses.stages.notifications.in_use'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->successNotificationTitle(__('academic.final_theses.stages.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.final_theses.stages.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFinalThesisStages::route('/'),
        ];
    }
}
