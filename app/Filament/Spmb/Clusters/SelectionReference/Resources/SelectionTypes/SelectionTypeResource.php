<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionTypes;

use App\Enums\SelectionPassingBasis;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionTypes\Pages\ManageSelectionTypes;
use App\Filament\Spmb\Clusters\SelectionReferenceCluster;
use App\Models\Reference\RefSelectionType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven master reference resource for SPMB Selection Types (Jenis Seleksi)
 * inside the Selection Reference cluster.
 */
class SelectionTypeResource extends Resource
{
    protected static ?string $cluster = SelectionReferenceCluster::class;

    protected static ?string $model = RefSelectionType::class;

    protected static ?string $slug = 'selection-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection_references.selection_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection_references.selection_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection_references.selection_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.selection_references.selection_types.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefSelectionType::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.selection_references.selection_types.fields.name'))
                ->required()
                ->maxLength(120),
            Select::make('passing_basis')
                ->label(__('spmb.selection_references.selection_types.fields.passing_basis'))
                ->options(SelectionPassingBasis::class)
                ->default(SelectionPassingBasis::Score->value)
                ->required()
                ->columnSpanFull(),
            Grid::make(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('is_mandatory')
                        ->label(__('spmb.selection_references.selection_types.fields.is_mandatory'))
                        ->default(false),
                    Toggle::make('uses_room')
                        ->label(__('spmb.selection_references.selection_types.fields.uses_room'))
                        ->default(false),
                    Toggle::make('is_test_free')
                        ->label(__('spmb.selection_references.selection_types.fields.is_test_free'))
                        ->default(false),
                    Toggle::make('is_cbt')
                        ->label(__('spmb.selection_references.selection_types.fields.is_cbt'))
                        ->default(false),
                    Toggle::make('requires_scheduled_upload')
                        ->label(__('spmb.selection_references.selection_types.fields.requires_scheduled_upload'))
                        ->default(false)
                        ->columnSpanFull(),
                ]),
            Textarea::make('description')
                ->label(__('spmb.selection_references.selection_types.fields.description'))
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.selection_references.selection_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.selection_references.selection_types.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('passing_basis')
                    ->label(__('spmb.selection_references.selection_types.fields.passing_basis'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_mandatory')
                    ->label(__('spmb.selection_references.selection_types.fields.is_mandatory'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('uses_room')
                    ->label(__('spmb.selection_references.selection_types.fields.uses_room'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_test_free')
                    ->label(__('spmb.selection_references.selection_types.fields.is_test_free'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_cbt')
                    ->label(__('spmb.selection_references.selection_types.fields.is_cbt'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('requires_scheduled_upload')
                    ->label(__('spmb.selection_references.selection_types.fields.requires_scheduled_upload'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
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
            'index' => ManageSelectionTypes::route('/'),
        ];
    }
}
