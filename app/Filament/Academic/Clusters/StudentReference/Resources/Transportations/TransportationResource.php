<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\Transportations;

use App\Filament\Academic\Clusters\StudentReference\Resources\Transportations\Pages\ManageTransportations;
use App\Filament\Academic\Clusters\StudentReferenceCluster;
use App\Models\Reference\RefTransportation;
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
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Mahasiswa
 * for managing student transportation modes (Transportasi / ms-transport).
 */
class TransportationResource extends Resource
{
    protected static ?string $cluster = StudentReferenceCluster::class;

    protected static ?string $model = RefTransportation::class;

    protected static ?string $slug = 'ms-transport';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.student_references.transportations.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.student_references.transportations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.student_references.transportations.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.student_references.transportations.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefTransportation::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.student_references.transportations.fields.name'))
                ->required()
                ->maxLength(100)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.student_references.transportations.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.student_references.transportations.fields.name'))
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
                        ->label(__('academic.student_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransportations::route('/'),
        ];
    }
}
