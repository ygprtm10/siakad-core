<?php

namespace App\Filament\Spmb\Clusters\RegionReference\Resources\Provinces;

use App\Enums\RegionLevel;
use App\Filament\Spmb\Clusters\RegionReference\Resources\Provinces\Pages\ManageProvinceReferences;
use App\Filament\Spmb\Clusters\RegionReferenceCluster;
use App\Models\Reference\Region;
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
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for Provinces (Provinsi) under Referensi > Wilayah.
 */
class ProvinceReferenceResource extends Resource
{
    protected static ?string $cluster = RegionReferenceCluster::class;

    protected static ?string $model = Region::class;

    protected static ?string $slug = 'provinces';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.region_references.provinces.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.region_references.provinces.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.region_references.provinces.plural_label');
    }

    /**
     * Scope query strictly to province-level regions.
     *
     * @return Builder<Region>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('level', RegionLevel::Province->value);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('feeder_region_id')
                ->label(__('spmb.region_references.provinces.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: Region::class, column: 'feeder_region_id', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.region_references.provinces.fields.name'))
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('feeder_region_id')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('feeder_region_id')
                    ->label(__('spmb.region_references.provinces.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.region_references.provinces.fields.name'))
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
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['level'] = RegionLevel::Province->value;
                        $data['parent_id'] = null;
                        $data['country_code'] = $data['country_code'] ?? 'IDN';

                        return $data;
                    }),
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
            'index' => ManageProvinceReferences::route('/'),
        ];
    }
}
