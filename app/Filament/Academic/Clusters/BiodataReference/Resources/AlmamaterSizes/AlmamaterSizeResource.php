<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\AlmamaterSizes;

use App\Filament\Academic\Clusters\BiodataReference\Resources\AlmamaterSizes\Pages\ManageAlmamaterSizes;
use App\Filament\Academic\Clusters\BiodataReferenceCluster;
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
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Biodata
 * for managing almamater jacket sizes (Jas Almamater / ms-almamater), reusing ref_almamater_sizes.
 */
class AlmamaterSizeResource extends Resource
{
    protected static ?string $cluster = BiodataReferenceCluster::class;

    protected static ?string $model = RefAlmamaterSize::class;

    protected static ?string $slug = 'ms-almamater';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.biodata_references.almamater_sizes.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.biodata_references.almamater_sizes.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.biodata_references.almamater_sizes.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.biodata_references.almamater_sizes.fields.code'))
                ->required()
                ->maxLength(15)
                ->unique(table: RefAlmamaterSize::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.biodata_references.almamater_sizes.fields.name'))
                ->required()
                ->maxLength(60)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.biodata_references.almamater_sizes.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.biodata_references.almamater_sizes.fields.name'))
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
                    DeleteBulkAction::make()
                        ->label(__('academic.biodata_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAlmamaterSizes::route('/'),
        ];
    }
}
