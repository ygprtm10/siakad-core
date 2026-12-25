<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeTypes;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeTypes\Pages\ManageEmployeeTypes;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\RefEmployeeType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing employee types (Jenis Pegawai / ms-jenispeg).
 */
class EmployeeTypeResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefEmployeeType::class;

    protected static ?string $slug = 'ms-jenispeg';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.employee_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.employee_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.employee_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('position_type')
                ->label(__('academic.employee_references.employee_types.fields.position_type'))
                ->options(static fn (): array => RefEmployeeType::positionTypeOptions())
                ->default(RefEmployeeType::POSITION_TYPE_LECTURER)
                ->native(false)
                ->required()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('academic.employee_references.employee_types.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefEmployeeType::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.employee_references.employee_types.fields.name'))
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
                    ->label(__('academic.employee_references.employee_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.employee_references.employee_types.fields.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('position_type')
                    ->label(__('academic.employee_references.employee_types.fields.position_type'))
                    ->options(static fn (): array => RefEmployeeType::positionTypeOptions())
                    ->default(RefEmployeeType::POSITION_TYPE_LECTURER)
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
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
            'index' => ManageEmployeeTypes::route('/'),
        ];
    }
}
