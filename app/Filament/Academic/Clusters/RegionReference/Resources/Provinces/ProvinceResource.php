<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Provinces;

use App\Filament\Academic\Clusters\RegionReference\Resources\Provinces\Pages\ManageProvinces;
use App\Filament\Academic\Clusters\RegionReferenceCluster;
use App\Models\Reference\RefProvince;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven master reference resource for Provinces (Provinsi / ms-propinsi)
 * under Data Pelengkap > Wilayah in SIM Akademik (/academic).
 */
class ProvinceResource extends Resource
{
    protected static ?string $cluster = RegionReferenceCluster::class;

    protected static ?string $model = RefProvince::class;

    protected static ?string $slug = 'ms-propinsi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.region_references.provinces.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.region_references.provinces.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.region_references.provinces.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.region_references.provinces.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefProvince::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
            TextInput::make('name')
                ->label(__('academic.region_references.provinces.fields.name'))
                ->required()
                ->maxLength(120),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.region_references.provinces.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.region_references.provinces.fields.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.region_references.actions.edit'))
                    ->label(__('academic.region_references.actions.edit')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.region_references.actions.delete'))
                    ->label(__('academic.region_references.actions.delete')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.region_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProvinces::route('/'),
        ];
    }
}
