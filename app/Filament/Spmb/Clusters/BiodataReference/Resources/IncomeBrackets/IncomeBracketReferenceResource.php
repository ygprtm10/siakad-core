<?php

namespace App\Filament\Spmb\Clusters\BiodataReference\Resources\IncomeBrackets;

use App\Filament\Spmb\Clusters\BiodataReference\Resources\IncomeBrackets\Pages\ManageIncomeBracketReferences;
use App\Filament\Spmb\Clusters\BiodataReferenceCluster;
use App\Models\Reference\RefIncomeBracket;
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
 * Modal-driven master reference resource for Income Brackets (Penghasilan) under Referensi > Biodata.
 */
class IncomeBracketReferenceResource extends Resource
{
    protected static ?string $cluster = BiodataReferenceCluster::class;

    protected static ?string $model = RefIncomeBracket::class;

    protected static ?string $slug = 'income-brackets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.biodata_references.income_brackets.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.biodata_references.income_brackets.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.biodata_references.income_brackets.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.biodata_references.income_brackets.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefIncomeBracket::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.biodata_references.income_brackets.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('kipk_points')
                ->label(__('spmb.biodata_references.income_brackets.fields.kipk_points'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->maxValue(65535)
                ->default(0)
                ->required()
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
                    ->label(__('spmb.biodata_references.income_brackets.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.biodata_references.income_brackets.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kipk_points')
                    ->label(__('spmb.biodata_references.income_brackets.fields.kipk_points'))
                    ->numeric()
                    ->alignEnd()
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
            'index' => ManageIncomeBracketReferences::route('/'),
        ];
    }
}
