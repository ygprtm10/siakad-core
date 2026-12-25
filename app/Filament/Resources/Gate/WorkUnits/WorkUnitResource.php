<?php

namespace App\Filament\Resources\Gate\WorkUnits;

use App\Enums\WorkUnitLevel;
use App\Filament\Resources\Gate\WorkUnits\Pages\ListWorkUnits;
use App\Filament\Resources\Gate\WorkUnits\Pages\ViewWorkUnit;
use App\Models\Reference\RefWorkUnit;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Icons\Heroicon;

/**
 * Strictly read-only hierarchical Filament resource for institutional work units (Pengguna > Unit Kerja).
 */
class WorkUnitResource extends Resource
{
    protected static ?string $model = RefWorkUnit::class;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.users');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.work_units.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('gate.work_units.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.work_units.plural_label');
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

    /**
     * Eager-load parent relation and order records in hierarchical traversal order.
     *
     * @return Builder<RefWorkUnit>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('gate.work_units.sections.detail'))
                ->columns(2)
                ->schema([
                    TextEntry::make('code')
                        ->label(__('gate.work_units.fields.unit_code')),
                    TextEntry::make('name')
                        ->label(__('gate.work_units.fields.name'))
                        ->weight(FontWeight::SemiBold),
                    TextEntry::make('parent.name')
                        ->label(__('gate.work_units.fields.parent_unit_detail'))
                        ->placeholder('-'),
                    TextEntry::make('short_name')
                        ->label(__('gate.work_units.fields.short_name'))
                        ->placeholder('-'),
                    TextEntry::make('name_en')
                        ->label(__('gate.work_units.fields.name_en'))
                        ->placeholder('-'),
                    IconEntry::make('is_academic')
                        ->label(__('gate.work_units.fields.is_academic'))
                        ->boolean(),
                    IconEntry::make('is_active')
                        ->label(__('gate.work_units.fields.is_active'))
                        ->boolean(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('code')
                    ->label(__('gate.work_units.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('gate.work_units.fields.name'))
                    ->formatStateUsing(static fn (RefWorkUnit $record): string => $record->tree_display_name)
                    ->weight(static fn (RefWorkUnit $record): FontWeight => match ($record->unit_level) {
                        WorkUnitLevel::University => FontWeight::Bold,
                        WorkUnitLevel::Faculty => FontWeight::SemiBold,
                        default => FontWeight::Normal,
                    })
                    ->searchable(),
                TextColumn::make('parent.name')
                    ->label(__('gate.work_units.fields.parent_unit'))
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkUnits::route('/'),
            'view' => ViewWorkUnit::route('/{record}'),
        ];
    }
}
