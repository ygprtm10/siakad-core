<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\ResidenceTypes;

use App\Filament\Academic\Clusters\StudentReference\Resources\ResidenceTypes\Pages\ManageResidenceTypes;
use App\Filament\Academic\Clusters\StudentReferenceCluster;
use App\Models\Reference\RefResidenceType;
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
 * for managing student residence types (Jenis Tinggal / ms-jenistinggal).
 */
class ResidenceTypeResource extends Resource
{
    protected static ?string $cluster = StudentReferenceCluster::class;

    protected static ?string $model = RefResidenceType::class;

    protected static ?string $slug = 'ms-jenistinggal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.student_references.residence_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.student_references.residence_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.student_references.residence_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.student_references.residence_types.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefResidenceType::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.student_references.residence_types.fields.name'))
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
                    ->label(__('academic.student_references.residence_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.student_references.residence_types.fields.name'))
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
            'index' => ManageResidenceTypes::route('/'),
        ];
    }
}
