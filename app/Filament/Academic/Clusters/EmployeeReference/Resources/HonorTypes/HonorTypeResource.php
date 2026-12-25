<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorTypes;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorTypes\Pages\ManageHonorTypes;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\RefHonorType;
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
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing honorarium types (Jenis Honor / ms-honor).
 */
class HonorTypeResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefHonorType::class;

    protected static ?string $slug = 'ms-honor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.honor_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.honor_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.honor_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.employee_references.honor_types.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(table: RefHonorType::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.employee_references.honor_types.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.employee_references.honor_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.employee_references.honor_types.fields.name'))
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
                        ->label(__('academic.employee_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageHonorTypes::route('/'),
        ];
    }
}
