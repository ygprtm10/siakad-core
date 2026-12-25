<?php

namespace App\Filament\Academic\Resources\CampusLocations;

use App\Filament\Academic\Resources\CampusLocations\Pages\ManageCampusLocations;
use App\Models\Reference\RefCampusLocation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing master campus locations (Lokasi Kampus / ms-kampus).
 */
class CampusLocationResource extends Resource
{
    protected static ?string $model = RefCampusLocation::class;

    protected static ?string $slug = 'ms-kampus';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 16;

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
        return __('academic.higher_education.campus_locations.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.campus_locations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.campus_locations.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.higher_education.campus_locations.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(table: RefCampusLocation::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('academic.higher_education.campus_locations.fields.name'))
                ->required()
                ->maxLength(150),
            TextInput::make('phone')
                ->label(__('academic.higher_education.campus_locations.fields.phone'))
                ->tel()
                ->maxLength(50)
                ->nullable(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.campus_locations.fields.is_active'))
                ->default(true),
            Textarea::make('address')
                ->label(__('academic.higher_education.campus_locations.fields.address'))
                ->rows(3)
                ->nullable()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.campus_locations.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.campus_locations.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('address')
                    ->label(__('academic.higher_education.campus_locations.fields.address'))
                    ->placeholder('-')
                    ->limit(60)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('academic.higher_education.campus_locations.fields.phone'))
                    ->placeholder('-')
                    ->searchable(),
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
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCampusLocations::route('/'),
        ];
    }
}
