<?php

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Application Administration dashboard widget listing recent user login timestamps.
 */
class RecentLoginActivityWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('gate.admin_dashboard.recent_login_heading'))
            ->query(static fn (): Builder => User::query()
                ->with('roles')
                ->whereNotNull('last_login_at')
                ->orderByDesc('last_login_at'))
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('name')
                    ->label(__('gate.users.fields.name'))
                    ->searchable(),
                TextColumn::make('username')
                    ->label(__('gate.users.fields.username'))
                    ->placeholder('-'),
                TextColumn::make('email')
                    ->label(__('gate.users.fields.email')),
                TextColumn::make('roles.name')
                    ->label(__('gate.users.fields.roles'))
                    ->badge()
                    ->separator(','),
                IconColumn::make('is_active')
                    ->label(__('gate.users.fields.is_active'))
                    ->boolean(),
                TextColumn::make('last_login_at')
                    ->label(__('gate.users.fields.last_login_at'))
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}

