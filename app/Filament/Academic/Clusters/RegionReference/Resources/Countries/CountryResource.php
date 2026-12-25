<?php

namespace App\Filament\Academic\Clusters\RegionReference\Resources\Countries;

use App\Filament\Academic\Clusters\RegionReference\Resources\Countries\Pages\ManageCountries;
use App\Filament\Academic\Clusters\RegionReferenceCluster;
use App\Models\Reference\RefCountry;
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
 * Modal-driven master reference resource for Countries (Negara / ms-negara)
 * under Data Pelengkap > Wilayah in SIM Akademik (/academic).
 */
class CountryResource extends Resource
{
    protected static ?string $cluster = RegionReferenceCluster::class;

    protected static ?string $model = RefCountry::class;

    protected static ?string $slug = 'ms-negara';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.region_references.countries.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.region_references.countries.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.region_references.countries.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.region_references.countries.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefCountry::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.region_references.countries.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('emis_code')
                ->label(__('academic.region_references.countries.fields.emis_code'))
                ->nullable()
                ->maxLength(30)
                ->dehydrateStateUsing(static fn (?string $state): ?string => filled($state) ? trim((string) $state) : null)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.region_references.countries.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.region_references.countries.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('emis_code')
                    ->label(__('academic.region_references.countries.fields.emis_code'))
                    ->placeholder('-')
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
            'index' => ManageCountries::route('/'),
        ];
    }
}
