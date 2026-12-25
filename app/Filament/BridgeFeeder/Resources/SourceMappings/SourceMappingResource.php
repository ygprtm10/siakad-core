<?php

namespace App\Filament\BridgeFeeder\Resources\SourceMappings;

use App\Enums\BridgefeederSourceCategory;
use App\Filament\BridgeFeeder\Resources\SourceMappings\Pages\ManageSourceMappings;
use App\Models\BridgeFeeder\BridgefeederSourceMapping;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Filament\Support\Icons\Heroicon;

/**
 * Pengaturan > Pemetaan Sumber resource mapping SIAKAD reference codes to Neo Feeder dictionaries.
 */
class SourceMappingResource extends Resource
{
    protected static ?string $model = BridgefeederSourceMapping::class;

    protected static ?string $slug = 'pengaturan/pemetaan-sumber';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('bridgefeeder.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('bridgefeeder.navigation.items.source_mappings');
    }

    public static function getModelLabel(): string
    {
        return __('bridgefeeder.settings.source_mappings.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bridgefeeder.settings.source_mappings.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('category')
                ->label(__('bridgefeeder.settings.source_mappings.fields.category'))
                ->options(BridgefeederSourceCategory::options())
                ->required()
                ->columnSpanFull(),
            TextInput::make('siakad_code')
                ->label(__('bridgefeeder.settings.source_mappings.fields.siakad_code'))
                ->required()
                ->maxLength(50),
            TextInput::make('siakad_label')
                ->label(__('bridgefeeder.settings.source_mappings.fields.siakad_label'))
                ->required()
                ->maxLength(150),
            TextInput::make('feeder_code')
                ->label(__('bridgefeeder.settings.source_mappings.fields.feeder_code'))
                ->maxLength(50),
            TextInput::make('feeder_label')
                ->label(__('bridgefeeder.settings.source_mappings.fields.feeder_label'))
                ->maxLength(150),
            Toggle::make('is_mapped')
                ->label(__('bridgefeeder.settings.source_mappings.fields.is_mapped'))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('category')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('category')
                    ->label(__('bridgefeeder.settings.source_mappings.columns.category'))
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('siakad_code')
                    ->label(__('bridgefeeder.settings.source_mappings.columns.siakad_code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('siakad_label')
                    ->label(__('bridgefeeder.settings.source_mappings.columns.siakad_label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('feeder_code')
                    ->label(__('bridgefeeder.settings.source_mappings.columns.feeder_code'))
                    ->weight(FontWeight::SemiBold)
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('feeder_label')
                    ->label(__('bridgefeeder.settings.source_mappings.columns.feeder_label'))
                    ->placeholder('-')
                    ->searchable(),
                IconColumn::make('is_mapped')
                    ->label(__('bridgefeeder.settings.source_mappings.columns.is_mapped'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('bridgefeeder.settings.source_mappings.filters.category'))
                    ->placeholder(__('bridgefeeder.settings.source_mappings.filters.all_categories'))
                    ->options(BridgefeederSourceCategory::options()),
                TernaryFilter::make('is_mapped')
                    ->label(__('bridgefeeder.settings.source_mappings.filters.status')),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->mutateDataUsing(static function (array $data): array {
                        if (filled($data['feeder_code'] ?? null) && ! array_key_exists('is_mapped', $data)) {
                            $data['is_mapped'] = true;
                        }

                        return $data;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSourceMappings::route('/'),
        ];
    }
}
