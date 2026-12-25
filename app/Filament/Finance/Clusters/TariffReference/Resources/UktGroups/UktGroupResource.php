<?php

namespace App\Filament\Finance\Clusters\TariffReference\Resources\UktGroups;

use App\Filament\Finance\Clusters\TariffReference\Resources\UktGroups\Pages\ManageUktGroups;
use App\Filament\Finance\Clusters\TariffReferenceCluster;
use App\Models\Finance\FinUktGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;

/**
 * Manage UKT groups and their KIP Kuliah designation.
 */
class UktGroupResource extends Resource
{
    protected static ?string $model = FinUktGroup::class;

    protected static ?string $cluster = TariffReferenceCluster::class;

    protected static ?string $slug = 'ms-kelompokukt';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('finance.tariff_references.ukt_groups.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.tariff_references.ukt_groups.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('finance.tariff_references.ukt_groups.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('finance.tariff_references.ukt_groups.fields.name'))
                ->required()
                ->maxLength(100),
            Checkbox::make('is_kip_kuliah')
                ->label(__('finance.tariff_references.ukt_groups.fields.is_kip_kuliah'))
                ->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('finance.tariff_references.ukt_groups.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('finance.tariff_references.ukt_groups.fields.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_kip_kuliah')
                    ->label(__('finance.tariff_references.ukt_groups.fields.is_kip_kuliah'))
                    ->boolean()
                    ->sortable(),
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUktGroups::route('/'),
        ];
    }
}
