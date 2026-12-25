<?php

namespace App\Filament\Academic\Clusters\BiodataReference\Resources\Religions;

use App\Filament\Academic\Clusters\BiodataReference\Resources\Religions\Pages\ManageReligions;
use App\Filament\Academic\Clusters\BiodataReferenceCluster;
use App\Models\Reference\Religion;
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
 * for managing religions (Agama / ms-agama), reusing the shared ref_religions table.
 */
class ReligionResource extends Resource
{
    protected static ?string $cluster = BiodataReferenceCluster::class;

    protected static ?string $model = Religion::class;

    protected static ?string $slug = 'ms-agama';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.biodata_references.religions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.biodata_references.religions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.biodata_references.religions.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.biodata_references.religions.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: Religion::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.biodata_references.religions.fields.name'))
                ->required()
                ->maxLength(100)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.biodata_references.religions.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.biodata_references.religions.fields.name'))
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
            'index' => ManageReligions::route('/'),
        ];
    }
}
