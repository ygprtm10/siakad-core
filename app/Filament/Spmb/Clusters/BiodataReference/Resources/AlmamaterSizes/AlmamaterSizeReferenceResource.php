<?php

namespace App\Filament\Spmb\Clusters\BiodataReference\Resources\AlmamaterSizes;

use App\Filament\Spmb\Clusters\BiodataReference\Resources\AlmamaterSizes\Pages\ManageAlmamaterSizeReferences;
use App\Filament\Spmb\Clusters\BiodataReferenceCluster;
use App\Models\Reference\RefAlmamaterSize;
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
 * Modal-driven master reference resource for Almamater Jacket Sizes (Jas Almamater) under Referensi > Biodata.
 */
class AlmamaterSizeReferenceResource extends Resource
{
    protected static ?string $cluster = BiodataReferenceCluster::class;

    protected static ?string $model = RefAlmamaterSize::class;

    protected static ?string $slug = 'almamater-sizes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.biodata_references.almamater_sizes.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.biodata_references.almamater_sizes.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.biodata_references.almamater_sizes.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.biodata_references.almamater_sizes.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefAlmamaterSize::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.biodata_references.almamater_sizes.fields.name'))
                ->required()
                ->maxLength(60)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.biodata_references.almamater_sizes.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.biodata_references.almamater_sizes.fields.name'))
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
            'index' => ManageAlmamaterSizeReferences::route('/'),
        ];
    }
}
