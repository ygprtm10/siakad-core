<?php

namespace App\Filament\Resources\Academic\Rooms;

use App\Filament\Resources\Academic\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Academic\Rooms\Pages\EditRoom;
use App\Filament\Resources\Academic\Rooms\Pages\ListRooms;
use App\Models\Academic\Room;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource for managing campus classrooms and laboratories.
 */
class RoomResource extends Resource
{
    protected static ?string $model = Room::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.rooms.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.rooms.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.rooms.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.rooms.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('academic.rooms.fields.name'))
                ->required()
                ->maxLength(100),
            TextInput::make('building')
                ->label(__('academic.rooms.fields.building'))
                ->maxLength(100),
            TextInput::make('capacity')
                ->label(__('academic.rooms.fields.capacity'))
                ->numeric()
                ->minValue(1)
                ->default(40)
                ->required(),
            Toggle::make('is_active')
                ->label(__('academic.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.rooms.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.rooms.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('building')
                    ->label(__('academic.rooms.fields.building'))
                    ->placeholder('-'),
                TextColumn::make('capacity')
                    ->label(__('academic.rooms.fields.capacity'))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('academic.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRooms::route('/'),
            'create' => CreateRoom::route('/create'),
            'edit' => EditRoom::route('/{record}/edit'),
        ];
    }
}
