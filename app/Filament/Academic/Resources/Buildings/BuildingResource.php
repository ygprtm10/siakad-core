<?php

namespace App\Filament\Academic\Resources\Buildings;

use App\Filament\Academic\Resources\Buildings\Pages\CreateBuilding;
use App\Filament\Academic\Resources\Buildings\Pages\EditBuilding;
use App\Filament\Academic\Resources\Buildings\Pages\ListBuildings;
use App\Filament\Academic\Resources\Buildings\Pages\ViewBuilding;
use App\Models\Reference\RefBuilding;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing campus buildings (Gedung Kampus / list-gedung).
 */
class BuildingResource extends Resource
{
    protected static ?string $model = RefBuilding::class;

    protected static ?string $slug = 'list-gedung';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.university_profile.nav_parent');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.buildings.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.buildings.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.buildings.plural_label');
    }

    /**
     * Eager-load the owning campus location relation to prevent N+1 queries.
     *
     * @return Builder<RefBuilding>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('campusLocation');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.buildings.detail_title'))
                    ->icon(Heroicon::OutlinedBuildingOffice)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextInput::make('code')
                                    ->label(__('academic.higher_education.buildings.fields.code'))
                                    ->required()
                                    ->maxLength(30)
                                    ->unique(table: RefBuilding::class, column: 'code', ignoreRecord: true),
                                TextInput::make('name')
                                    ->label(__('academic.higher_education.buildings.fields.name'))
                                    ->required()
                                    ->maxLength(150),
                                Select::make('ref_campus_location_id')
                                    ->label(__('academic.higher_education.buildings.fields.campus_location'))
                                    ->relationship('campusLocation', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->required(),
                                Textarea::make('address')
                                    ->label(__('academic.higher_education.buildings.fields.address'))
                                    ->rows(3)
                                    ->nullable(),
                                TextInput::make('phone')
                                    ->label(__('academic.higher_education.buildings.fields.phone'))
                                    ->tel()
                                    ->maxLength(50)
                                    ->nullable(),
                            ]),
                        Group::make()
                            ->schema([
                                TextInput::make('floors_count')
                                    ->label(__('academic.higher_education.buildings.fields.floors_count'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(65535)
                                    ->default(1)
                                    ->required(),
                                TextInput::make('rooms_count')
                                    ->label(__('academic.higher_education.buildings.fields.rooms_count'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(65535)
                                    ->default(0)
                                    ->required(),
                                TextInput::make('latitude')
                                    ->label(__('academic.higher_education.buildings.fields.latitude'))
                                    ->placeholder('-7.xxxxxxx')
                                    ->maxLength(30)
                                    ->required(),
                                TextInput::make('longitude')
                                    ->label(__('academic.higher_education.buildings.fields.longitude'))
                                    ->placeholder('112.xxxxxxx')
                                    ->maxLength(30)
                                    ->required(),
                                Checkbox::make('is_active')
                                    ->label(__('academic.higher_education.buildings.fields.is_active'))
                                    ->default(true),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.buildings.detail_title'))
                    ->icon(Heroicon::OutlinedBuildingOffice)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('academic.higher_education.buildings.fields.code'))
                            ->weight(FontWeight::SemiBold),
                        TextEntry::make('floors_count')
                            ->label(__('academic.higher_education.buildings.fields.floors_count'))
                            ->numeric(),
                        TextEntry::make('name')
                            ->label(__('academic.higher_education.buildings.fields.name')),
                        TextEntry::make('rooms_count')
                            ->label(__('academic.higher_education.buildings.fields.rooms_count'))
                            ->numeric(),
                        TextEntry::make('campusLocation.name')
                            ->label(__('academic.higher_education.buildings.fields.campus_location'))
                            ->placeholder('-'),
                        TextEntry::make('latitude')
                            ->label(__('academic.higher_education.buildings.fields.latitude')),
                        TextEntry::make('phone')
                            ->label(__('academic.higher_education.buildings.fields.phone'))
                            ->placeholder('-'),
                        TextEntry::make('longitude')
                            ->label(__('academic.higher_education.buildings.fields.longitude')),
                        TextEntry::make('address')
                            ->label(__('academic.higher_education.buildings.fields.address'))
                            ->placeholder('-'),
                        IconEntry::make('is_active')
                            ->label(__('academic.higher_education.buildings.fields.is_active'))
                            ->boolean(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.buildings.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.buildings.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('campusLocation.name')
                    ->label(__('academic.higher_education.buildings.fields.campus_location'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('academic.higher_education.buildings.fields.phone'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('floors_count')
                    ->label(__('academic.higher_education.buildings.fields.floors_count'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('rooms_count')
                    ->label(__('academic.higher_education.buildings.fields.rooms_count'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_campus_location_id')
                    ->label(__('academic.higher_education.buildings.fields.campus_location'))
                    ->relationship('campusLocation', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBuildings::route('/'),
            'create' => CreateBuilding::route('/create'),
            'view' => ViewBuilding::route('/{record}'),
            'edit' => EditBuilding::route('/{record}/edit'),
        ];
    }
}
