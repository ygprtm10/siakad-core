<?php

namespace App\Filament\Resources\Gate\ActivityLogs;

use App\Filament\Resources\Gate\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Gate\ActivityLogs\Pages\ViewActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Read-only Filament resource for inspecting audit trail activity logs.
 */
class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.logs');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.activity_logs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('gate.activity_logs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.activity_logs.plural_label');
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('gate.activity_logs.sections.summary'))
                ->columns(2)
                ->schema([
                    TextEntry::make('log_name')
                        ->label(__('gate.activity_logs.fields.log_name'))
                        ->badge(),
                    TextEntry::make('event')
                        ->label(__('gate.activity_logs.fields.event'))
                        ->badge()
                        ->formatStateUsing(static fn (?string $state): string => $state !== null
                            ? __('gate.activity_logs.events.'.$state)
                            : '-'),
                    TextEntry::make('description')
                        ->label(__('gate.activity_logs.fields.description'))
                        ->columnSpanFull(),
                    TextEntry::make('causer.name')
                        ->label(__('gate.activity_logs.fields.causer'))
                        ->placeholder(__('gate.activity_logs.system')),
                    TextEntry::make('created_at')
                        ->label(__('gate.activity_logs.fields.created_at'))
                        ->dateTime(),
                    TextEntry::make('subject_type')
                        ->label(__('gate.activity_logs.fields.subject_type'))
                        ->formatStateUsing(static fn (?string $state): string => $state !== null ? class_basename($state) : '-'),
                    TextEntry::make('subject_id')
                        ->label(__('gate.activity_logs.fields.subject_id'))
                        ->placeholder('-'),
                ]),
            Section::make(__('gate.activity_logs.sections.changes'))
                ->schema([
                    KeyValueEntry::make('attribute_changes')
                        ->label(__('gate.activity_logs.fields.attribute_changes'))
                        ->getStateUsing(static fn (Activity $record): array => self::flattenForKeyValue($record->attribute_changes?->toArray() ?? [])),
                ]),
            Section::make(__('gate.activity_logs.sections.properties'))
                ->schema([
                    KeyValueEntry::make('properties')
                        ->label(__('gate.activity_logs.fields.properties'))
                        ->getStateUsing(static fn (Activity $record): array => self::flattenForKeyValue($record->properties?->toArray() ?? [])),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('gate.activity_logs.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('log_name')
                    ->label(__('gate.activity_logs.fields.log_name'))
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('event')
                    ->label(__('gate.activity_logs.fields.event'))
                    ->badge()
                    ->color(static fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('gate.activity_logs.fields.description'))
                    ->searchable()
                    ->limit(60),
                TextColumn::make('causer.name')
                    ->label(__('gate.activity_logs.fields.causer'))
                    ->placeholder(__('gate.activity_logs.system'))
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label(__('gate.activity_logs.fields.subject_type'))
                    ->formatStateUsing(static fn (?string $state): string => $state !== null ? class_basename($state) : '-')
                    ->sortable(),
                TextColumn::make('subject_id')
                    ->label(__('gate.activity_logs.fields.subject_id'))
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('causer_id')
                    ->label(__('gate.activity_logs.filters.causer'))
                    ->options(static fn (): array => User::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('causer_type', User::class)->where('causer_id', $data['value'])
                        : $query),
                SelectFilter::make('subject_type')
                    ->label(__('gate.activity_logs.filters.subject_type'))
                    ->options(static fn (): array => Activity::query()
                        ->whereNotNull('subject_type')
                        ->distinct()
                        ->pluck('subject_type')
                        ->mapWithKeys(static fn (string $type): array => [$type => class_basename($type)])
                        ->all()),
                SelectFilter::make('event')
                    ->label(__('gate.activity_logs.filters.event'))
                    ->options([
                        'created' => __('gate.activity_logs.events.created'),
                        'updated' => __('gate.activity_logs.events.updated'),
                        'deleted' => __('gate.activity_logs.events.deleted'),
                        'impersonate_enter' => __('gate.activity_logs.events.impersonate_enter'),
                        'impersonate_leave' => __('gate.activity_logs.events.impersonate_leave'),
                    ]),
                Filter::make('created_at')
                    ->label(__('gate.activity_logs.filters.date_range'))
                    ->schema([
                        DatePicker::make('from')
                            ->label(__('gate.activity_logs.fields.from_date')),
                        DatePicker::make('until')
                            ->label(__('gate.activity_logs.fields.until_date')),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, static fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, static fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
            'view' => ViewActivityLog::route('/{record}'),
        ];
    }

    /**
     * Flatten nested change/property arrays into scalar key-value pairs for KeyValueEntry rendering.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function flattenForKeyValue(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result[(string) $key] = (string) json_encode($value, JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $result[(string) $key] = $value ? 'true' : 'false';
            } elseif ($value === null) {
                $result[(string) $key] = 'null';
            } else {
                $result[(string) $key] = (string) $value;
            }
        }

        return $result;
    }
}
