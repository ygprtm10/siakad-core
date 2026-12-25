<?php

namespace App\Filament\BridgeFeeder\Resources\ProgramMappings;

use App\Filament\BridgeFeeder\Resources\ProgramMappings\Pages\ManageProgramMappings;
use App\Models\BridgeFeeder\BridgefeederProgramMapping;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Filament\Support\Icons\Heroicon;

/**
 * Pengaturan > Program Studi resource mapping local SIAKAD study programs to Neo Feeder Prodi IDs.
 */
class ProgramMappingResource extends Resource
{
    protected static ?string $model = BridgefeederProgramMapping::class;

    protected static ?string $slug = 'pengaturan/program-studi';

    protected static ?int $navigationSort = 2;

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
        return __('bridgefeeder.navigation.items.program_mappings');
    }

    public static function getModelLabel(): string
    {
        return __('bridgefeeder.settings.program_mappings.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bridgefeeder.settings.program_mappings.plural_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('studyProgram');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('feeder_prodi_id')
                ->label(__('bridgefeeder.settings.program_mappings.fields.feeder_prodi_id'))
                ->maxLength(64)
                ->columnSpanFull(),
            TextInput::make('feeder_prodi_code')
                ->label(__('bridgefeeder.settings.program_mappings.fields.feeder_prodi_code'))
                ->maxLength(30),
            TextInput::make('feeder_prodi_name')
                ->label(__('bridgefeeder.settings.program_mappings.fields.feeder_prodi_name'))
                ->maxLength(150),
            Toggle::make('is_connected')
                ->label(__('bridgefeeder.settings.program_mappings.fields.is_connected'))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('studyProgram.code')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.code'))
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.name')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('feeder_prodi_id')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.feeder_id'))
                    ->copyable()
                    ->limit(24)
                    ->placeholder('-'),
                TextColumn::make('feeder_prodi_code')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.feeder_code'))
                    ->placeholder('-'),
                TextColumn::make('feeder_prodi_name')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.feeder_name'))
                    ->placeholder('-'),
                IconColumn::make('is_connected')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.is_connected'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('last_synced_at')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.last_synced_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_connected')
                    ->label(__('bridgefeeder.settings.program_mappings.columns.is_connected')),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['last_synced_at'] = now();
                        if (blank($data['feeder_prodi_id'] ?? null)) {
                            $data['is_connected'] = false;
                        }

                        return $data;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProgramMappings::route('/'),
        ];
    }
}
