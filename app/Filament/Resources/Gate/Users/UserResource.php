<?php

namespace App\Filament\Resources\Gate\Users;

use App\Filament\Resources\Gate\Users\Pages\CreateUser;
use App\Filament\Resources\Gate\Users\Pages\EditUser;
use App\Filament\Resources\Gate\Users\Pages\ListUsers;
use App\Filament\Resources\Gate\Users\Pages\ViewUser;
use App\Models\User;
use App\Services\Gate\UnitScopeService;
use App\Services\Gate\UserPasswordService;
use App\Services\Gate\WorkUnitSyncService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Full SEVIMA-aligned Filament 5 resource for managing user accounts, password resets/changes,
 * multi-role assignments, and hierarchical work unit scopes (Pengguna > User).
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.users');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.users.menu_label');
    }

    public static function getModelLabel(): string
    {
        return __('gate.users.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.users.plural_label');
    }

    /**
     * Eager-load roles and unit scopes to keep user list and detail queries N+1 free.
     *
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['roles', 'unitScopes.studyProgram']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 2])
                ->columnSpanFull()
                ->schema([
                    Section::make(__('gate.users.sections.profile'))
                        ->schema([
                            TextInput::make('username')
                                ->label(__('gate.users.fields.username_short'))
                                ->required()
                                ->maxLength(60)
                                ->unique(ignoreRecord: true),
                            TextInput::make('name')
                                ->label(__('gate.users.fields.display_name'))
                                ->required()
                                ->maxLength(255),
                            Checkbox::make('is_active')
                                ->label(__('gate.users.fields.is_active_question'))
                                ->helperText(__('gate.users.fields.is_active_helper'))
                                ->default(true),
                            DatePicker::make('expired_at')
                                ->label(__('gate.users.fields.expired_at')),
                            TextInput::make('phone')
                                ->label(__('gate.users.fields.phone'))
                                ->tel()
                                ->maxLength(30),
                            TextInput::make('email')
                                ->label(__('gate.users.fields.email'))
                                ->email()
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true),
                        ]),
                    Section::make(__('gate.users.sections.security_and_roles'))
                        ->schema([
                            Checkbox::make('is_email_valid')
                                ->label(__('gate.users.fields.is_email_valid'))
                                ->default(false),
                            Checkbox::make('generate_default_password')
                                ->label(__('gate.users.fields.generate_default_password'))
                                ->helperText(__('gate.users.fields.generate_default_password_helper'))
                                ->live()
                                ->dehydrated(false)
                                ->afterStateUpdated(static function (bool $state, Set $set): void {
                                    if ($state) {
                                        $set('default_password_plain', app(UserPasswordService::class)->generateDefaultPassword(8));
                                    }
                                }),
                            TextInput::make('default_password_plain')
                                ->label(__('gate.users.fields.default_password'))
                                ->required(static fn (string $operation): bool => $operation === 'create')
                                ->minLength(8)
                                ->maxLength(100),
                            Select::make('roles')
                                ->label(__('gate.users.fields.user_roles'))
                                ->relationship('roles', 'name')
                                ->multiple()
                                ->preload()
                                ->searchable(),
                            Select::make('work_unit_ids')
                                ->label(__('gate.users.fields.user_work_units'))
                                ->helperText(__('gate.users.fields.user_work_units_helper'))
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->options(static fn (): array => app(WorkUnitSyncService::class)->getSelectOptions())
                                ->dehydrated(false),
                        ]),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('gate.users.sections.profile'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('username')
                        ->label(__('gate.users.fields.username_short'))
                        ->placeholder('-'),
                    TextEntry::make('name')
                        ->label(__('gate.users.fields.display_name')),
                    IconEntry::make('is_active')
                        ->label(__('gate.users.fields.is_active_question'))
                        ->boolean(),
                    TextEntry::make('expired_at')
                        ->label(__('gate.users.fields.expired_at'))
                        ->date('d M Y')
                        ->placeholder('-'),
                    TextEntry::make('phone')
                        ->label(__('gate.users.fields.phone'))
                        ->placeholder('-'),
                    TextEntry::make('email')
                        ->label(__('gate.users.fields.email')),
                    IconEntry::make('is_email_valid')
                        ->label(__('gate.users.fields.is_email_valid'))
                        ->boolean(),
                    TextEntry::make('default_password_plain')
                        ->label(__('gate.users.fields.default_password'))
                        ->placeholder('-')
                        ->copyable(),
                    TextEntry::make('last_login_at')
                        ->label(__('gate.users.fields.last_login_at'))
                        ->dateTime('d M Y H:i:s')
                        ->placeholder('-'),
                    TextEntry::make('last_login_ip')
                        ->label(__('gate.users.fields.last_login_ip'))
                        ->placeholder('-'),
                ]),
            Section::make(__('gate.users.sections.user_roles'))
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('role_assignments')
                        ->hiddenLabel()
                        ->getStateUsing(static fn (User $record): array => app(UnitScopeService::class)->buildRoleAssignmentRows($record))
                        ->placeholder(__('gate.users.role_table.empty'))
                        ->table([
                            TableColumn::make(__('gate.users.role_table.number')),
                            TableColumn::make(__('gate.users.role_table.role')),
                            TableColumn::make(__('gate.users.role_table.work_unit')),
                            TableColumn::make(__('gate.users.role_table.user')),
                        ])
                        ->schema([
                            TextEntry::make('number'),
                            TextEntry::make('role')->badge(),
                            TextEntry::make('work_unit'),
                            TextEntry::make('user'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('username')
                    ->label(__('gate.users.fields.username_short'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('name')
                    ->label(__('gate.users.fields.display_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('gate.users.fields.email'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label(__('gate.users.fields.status'))
                    ->badge()
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('gate.users.statuses.active')
                        : __('gate.users.statuses.inactive'))
                    ->color(static fn (bool $state): string => $state ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label(__('gate.users.fields.role_user'))
                    ->badge()
                    ->separator(',')
                    ->placeholder('-'),
                TextColumn::make('last_login_at')
                    ->label(__('gate.users.fields.last_login_at'))
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label(__('gate.users.filters.role'))
                    ->relationship('roles', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('work_unit_id')
                    ->label(__('gate.users.filters.work_unit'))
                    ->options(static fn (): array => app(WorkUnitSyncService::class)->getSelectOptions())
                    ->searchable()
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? app(UnitScopeService::class)->filterUsersByWorkUnit($query, (int) $data['value'])
                        : $query),
                SelectFilter::make('is_active')
                    ->label(__('gate.users.filters.status'))
                    ->options([
                        '1' => __('gate.users.statuses.active'),
                        '0' => __('gate.users.statuses.inactive'),
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if ($value === '1') {
                            return $query->where('is_active', true);
                        }

                        if ($value === '0') {
                            return $query->where('is_active', false);
                        }

                        return $query;
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                Action::make('resetPassword')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('gate.users.actions.reset_password'))
                    ->label(__('gate.users.actions.reset_password'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('gate.users.modals.reset_password.heading'))
                    ->modalDescription(__('gate.users.modals.reset_password.description'))
                    ->modalSubmitActionLabel(__('gate.users.modals.reset_password.submit'))
                    ->visible(static fn (User $record): bool => static::canEdit($record))
                    ->action(static function (User $record): void {
                        app(UserPasswordService::class)->resetToDefaultPassword($record);

                        Notification::make()
                            ->success()
                            ->title(__('gate.users.notifications.password_reset', ['name' => $record->name]))
                            ->send();
                    }),
                Action::make('changePassword')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('gate.users.actions.change_password'))
                    ->label(__('gate.users.actions.change_password'))
                    ->icon(Heroicon::OutlinedKey)
                    ->color('info')
                    ->modalHeading(__('gate.users.modals.change_password.heading'))
                    ->modalSubmitActionLabel(__('gate.users.modals.change_password.submit'))
                    ->modalCancelActionLabel(__('gate.users.modals.change_password.cancel'))
                    ->visible(static fn (User $record): bool => static::canEdit($record))
                    ->schema([
                        TextInput::make('username')
                            ->label(__('gate.users.fields.username_short'))
                            ->default(static fn (User $record): string => (string) ($record->username ?: $record->email))
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('new_password')
                            ->label(__('gate.users.fields.new_password'))
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(8)
                            ->maxLength(100),
                        TextInput::make('new_password_confirmation')
                            ->label(__('gate.users.fields.confirm_password'))
                            ->password()
                            ->revealable()
                            ->required()
                            ->same('new_password'),
                    ])
                    ->action(static function (User $record, array $data): void {
                        app(UserPasswordService::class)->changePassword($record, (string) $data['new_password']);

                        Notification::make()
                            ->success()
                            ->title(__('gate.users.notifications.password_changed', ['name' => $record->name]))
                            ->send();
                    }),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('gate.users.actions.delete'))
                    ->label(__('gate.users.actions.delete')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('gate.users.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
