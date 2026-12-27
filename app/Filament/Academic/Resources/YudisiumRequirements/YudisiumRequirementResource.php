<?php

namespace App\Filament\Academic\Resources\YudisiumRequirements;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumRequirements\Pages\ListYudisiumRequirements;
use App\Models\Academic\YudisiumRequirement;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * 6th submenu under SIM Akademik Perkuliahan > Data Yudisium:
 * Syarat Yudisium (slug: ms-syaratwisuda, sort: 6).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 * System default rows (KTP (Default) & Pas Foto (Default)) have is_system_default = true
 * and are protected from editing, toggling, and deletion.
 */
class YudisiumRequirementResource extends Resource
{
    protected static ?string $model = YudisiumRequirement::class;

    protected static ?string $slug = 'ms-syaratwisuda';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_yudisium';
    }

    public static function getNavigationLabel(): string
    {
        return __('yudisium.requirements.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('yudisium.requirements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('yudisium.requirements.plural_label');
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
            && $record instanceof YudisiumRequirement
            && ! (bool) $record->is_system_default;
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage()
            && $record instanceof YudisiumRequirement
            && ! (bool) $record->is_system_default;
    }

    /**
     * @return Builder<YudisiumRequirement>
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
                    ->label(__('yudisium.requirements.fields.name'))
                    ->maxLength(255)
                    ->required(),

                Textarea::make('description')
                    ->label(__('yudisium.requirements.fields.description'))
                    ->rows(3)
                    ->maxLength(255)
                    ->nullable(),

                Toggle::make('is_active')
                    ->label(__('yudisium.requirements.fields.is_active_toggle'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('yudisium.requirements.search_placeholder'))
            ->recordActionsColumnLabel(__('yudisium.requirements.columns.actions'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('yudisium.requirements.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->width('4rem'),

                TextColumn::make('name')
                    ->label(__('yudisium.requirements.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('description')
                    ->label(__('yudisium.requirements.columns.description'))
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),

                ToggleColumn::make('is_active')
                    ->label(__('yudisium.requirements.columns.is_active'))
                    ->alignCenter()
                    ->disabled(static fn (YudisiumRequirement $record): bool => ! self::canManage() || (bool) $record->is_system_default),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('yudisium.actions.edit'))
                    ->visible(static fn (YudisiumRequirement $record): bool => self::canEdit($record))
                    ->modalHeading(__('yudisium.requirements.modals.edit_heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('yudisium.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->successNotificationTitle(__('yudisium.requirements.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('yudisium.actions.delete'))
                    ->visible(static fn (YudisiumRequirement $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('yudisium.requirements.modals.delete_heading'))
                    ->modalDescription(__('yudisium.requirements.modals.delete_description'))
                    ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                    ->before(static function (YudisiumRequirement $record, DeleteAction $action): void {
                        if ($record->periodRequirementItems()->exists()) {
                            Notification::make()
                                ->warning()
                                ->title(__('yudisium.requirements.notifications.in_use'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->successNotificationTitle(__('yudisium.requirements.notifications.deleted')),
            ])
            ->emptyStateHeading(__('yudisium.requirements.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYudisiumRequirements::route('/'),
        ];
    }
}
