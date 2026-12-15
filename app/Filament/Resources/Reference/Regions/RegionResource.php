<?php

namespace App\Filament\Resources\Reference\Regions;

use App\Enums\RegionLevel;
use App\Filament\Resources\Reference\Regions\Pages\CreateRegion;
use App\Filament\Resources\Reference\Regions\Pages\EditRegion;
use App\Filament\Resources\Reference\Regions\Pages\ListRegions;
use App\Models\Reference\Region;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing hierarchical Neo Feeder region references (ref_regions).
 */
class RegionResource extends Resource
{
    protected static ?string $model = Region::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 16;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('reference.regions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('reference.regions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reference.regions.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('feeder_region_id')
                ->label(__('reference.regions.fields.feeder_region_id'))
                ->required()
                ->maxLength(20)
                ->unique(ignoreRecord: true),
            Select::make('level')
                ->label(__('reference.regions.fields.level'))
                ->options(RegionLevel::class)
                ->required(),
            Select::make('parent_id')
                ->label(__('reference.regions.fields.parent'))
                ->relationship('parent', 'name')
                ->searchable()
                ->preload(),
            TextInput::make('name')
                ->label(__('reference.regions.fields.name'))
                ->required()
                ->maxLength(150),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('feeder_region_id')
            ->columns([
                TextColumn::make('feeder_region_id')
                    ->label(__('reference.regions.fields.feeder_region_id'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('reference.regions.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('level')
                    ->label(__('reference.regions.fields.level'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('parent.name')
                    ->label(__('reference.regions.fields.parent'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('feeder_synced_at')
                    ->label(__('reference.common.feeder_synced_at'))
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->label(__('reference.regions.fields.level'))
                    ->options(RegionLevel::class),
                SelectFilter::make('parent_id')
                    ->label(__('reference.regions.fields.parent'))
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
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
            'index' => ListRegions::route('/'),
            'create' => CreateRegion::route('/create'),
            'edit' => EditRegion::route('/{record}/edit'),
        ];
    }
}
