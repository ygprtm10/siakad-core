<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\LoginLogResource\Pages\ListLoginLogs;
use App\Models\Gate\AdminLoginLog;
use App\Models\Gate\Role;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only Filament 5 resource for SEVIMA-aligned User Login Activity monitoring (Log > Log Login).
 */
class LoginLogResource extends Resource
{
    protected static ?string $model = AdminLoginLog::class;

    protected static ?string $slug = 'list-log';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.logs');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.login_logs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('gate.login_logs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.login_logs.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('logged_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('logged_at')
                    ->label(__('gate.login_logs.columns.logged_at'))
                    ->dateTime('d M Y, H:i:s')
                    ->sortable(),
                TextColumn::make('username')
                    ->label(__('gate.login_logs.columns.username'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user_name')
                    ->label(__('gate.login_logs.columns.user_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('activity')
                    ->label(__('gate.login_logs.columns.activity'))
                    ->badge()
                    ->color(static fn (?string $state): string => $state === 'logout' ? 'gray' : 'success')
                    ->sortable(),
                TextColumn::make('activity_sequence')
                    ->label(__('gate.login_logs.columns.activity_sequence'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('ip_address')
                    ->label(__('gate.login_logs.columns.ip_address'))
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label(__('gate.login_logs.filters.role'))
                    ->placeholder(__('gate.login_logs.filters.all_roles'))
                    ->options(static fn (): array => Role::query()
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(static fn (Role $role): array => [$role->getKey() => $role->display_label])
                        ->all())
                    ->searchable()
                    ->preload()
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('user.roles', static fn (Builder $roleQuery): Builder => $roleQuery->where('roles.id', (int) $data['value']))
                        : $query),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLoginLogs::route('/'),
        ];
    }
}
