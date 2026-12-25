<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionCompositions;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionCompositions\Pages\ManageSelectionCompositions;
use App\Filament\Spmb\Clusters\SelectionReferenceCluster;
use App\Models\Reference\RefSelectionComposition;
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
 * Modal-driven master reference resource for SPMB Selection Compositions (Komposisi Seleksi)
 * inside the Selection Reference cluster.
 */
class SelectionCompositionResource extends Resource
{
    protected static ?string $cluster = SelectionReferenceCluster::class;

    protected static ?string $model = RefSelectionComposition::class;

    protected static ?string $slug = 'selection-compositions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection_references.selection_compositions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection_references.selection_compositions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection_references.selection_compositions.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.selection_references.selection_compositions.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefSelectionComposition::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.selection_references.selection_compositions.fields.name'))
                ->required()
                ->maxLength(120),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.selection_references.selection_compositions.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.selection_references.selection_compositions.fields.name'))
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
            'index' => ManageSelectionCompositions::route('/'),
        ];
    }
}
