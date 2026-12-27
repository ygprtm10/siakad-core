<?php

namespace App\Filament\Academic\Resources\EdomCategories;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\EdomCategories\Pages\ListEdomCategories;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\EdomCategory;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * 3rd submenu under SIM Akademik Perkuliahan > Kuesioner:
 * Kategori Edom (slug: ms-katedom, sort: 3).
 */
class EdomCategoryResource extends Resource
{
    protected static ?string $model = EdomCategory::class;

    protected static ?string $slug = 'ms-katedom';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.kuesioner';
    }

    public static function getNavigationLabel(): string
    {
        return __('questionnaire.categories.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('questionnaire.categories.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('questionnaire.categories.plural_label');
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
     * @return Builder<EdomCategory>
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
                TextInput::make('sort_order')
                    ->label(__('questionnaire.categories.fields.sort_order'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->required(),

                TextInput::make('name')
                    ->label(__('questionnaire.categories.fields.name'))
                    ->maxLength(150)
                    ->unique(ignoreRecord: true)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('questionnaire.categories.search_placeholder'))
            ->recordActionsColumnLabel(__('questionnaire.categories.columns.actions'))
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('questionnaire.categories.columns.no'))
                    ->alignCenter()
                    ->sortable()
                    ->width('5rem')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('questionnaire.categories.columns.name'))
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
                    ->tooltip(__('questionnaire.actions.edit'))
                    ->visible(static fn (EdomCategory $record): bool => self::canEdit($record))
                    ->modalHeading(__('questionnaire.categories.modals.edit_heading'))
                    ->modalWidth('md')
                    ->modalSubmitActionLabel(__('questionnaire.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                    ->successNotificationTitle(__('questionnaire.categories.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('questionnaire.actions.delete'))
                    ->visible(static fn (EdomCategory $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('questionnaire.categories.modals.delete_heading'))
                    ->modalDescription(__('questionnaire.categories.modals.delete_description'))
                    ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                    ->successNotificationTitle(__('questionnaire.categories.notifications.deleted')),
            ])
            ->emptyStateHeading(__('questionnaire.categories.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEdomCategories::route('/'),
        ];
    }
}
