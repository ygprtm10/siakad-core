<?php

namespace App\Filament\Resources\Gate\Users;

use App\Filament\Resources\Gate\Users\Pages\CreateUser;
use App\Filament\Resources\Gate\Users\Pages\EditUser;
use App\Filament\Resources\Gate\Users\Pages\ListUsers;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use STS\FilamentImpersonate\Actions\Impersonate;

/**
 * Filament resource for managing system users, role assignments, unit scopes, and impersonation.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.gate');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.users.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('gate.users.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.users.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('gate.users.sections.account'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label(__('gate.users.fields.name'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('username')
                        ->label(__('gate.users.fields.username'))
                        ->maxLength(60)
                        ->unique(ignoreRecord: true),
                    TextInput::make('email')
                        ->label(__('gate.users.fields.email'))
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('password')
                        ->label(__('gate.users.fields.password'))
                        ->password()
                        ->revealable()
                        ->required(static fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(static fn (?string $state): bool => filled($state))
                        ->minLength(8)
                        ->maxLength(255),
                    Select::make('locale')
                        ->label(__('gate.users.fields.locale'))
                        ->options([
                            'id' => __('gate.locales.id'),
                            'en' => __('gate.locales.en'),
                        ])
                        ->default('id')
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('gate.users.fields.is_active'))
                        ->default(true),
                ]),
            Section::make(__('gate.users.sections.access'))
                ->columns(2)
                ->schema([
                    Select::make('roles')
                        ->label(__('gate.users.fields.roles'))
                        ->relationship('roles', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable(),
                    Select::make('study_program_ids')
                        ->label(__('gate.users.fields.study_programs'))
                        ->helperText(__('gate.users.fields.study_programs_helper'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(static fn (): array => StudyProgram::query()
                            ->withoutUnitScope()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->dehydrated(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('gate.users.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->label(__('gate.users.fields.username'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('email')
                    ->label(__('gate.users.fields.email'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label(__('gate.users.fields.roles'))
                    ->badge()
                    ->separator(','),
                TextColumn::make('studyPrograms.name')
                    ->label(__('gate.users.fields.study_programs'))
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),
                TextColumn::make('locale')
                    ->label(__('gate.users.fields.locale'))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => strtoupper($state)),
                IconColumn::make('is_active')
                    ->label(__('gate.users.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('last_login_at')
                    ->label(__('gate.users.fields.last_login_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('gate.users.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label(__('gate.users.filters.role'))
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),
                SelectFilter::make('study_program_id')
                    ->label(__('gate.users.filters.study_program'))
                    ->options(static fn (): array => StudyProgram::query()
                        ->withoutUnitScope()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('unitScopes', static fn (Builder $scopeQuery): Builder => $scopeQuery->where('study_program_id', $data['value']))
                        : $query),
                TernaryFilter::make('is_active')
                    ->label(__('gate.users.filters.is_active')),
            ])
            ->recordActions([
                Impersonate::make()
                    ->label(__('gate.users.actions.impersonate'))
                    ->redirectTo(static fn (User $record): string => $record->getPrimaryPanelPath())
                    ->backTo(static fn (): string => static::getUrl('index')),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
