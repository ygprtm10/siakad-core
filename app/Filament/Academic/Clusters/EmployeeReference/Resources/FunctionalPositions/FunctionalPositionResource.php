<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\FunctionalPositions;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\FunctionalPositions\Pages\ManageFunctionalPositions;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\RefFunctionalPosition;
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
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing functional positions (Jabatan Fungsional / ms-jabfung).
 */
class FunctionalPositionResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefFunctionalPosition::class;

    protected static ?string $slug = 'ms-jabfung';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.functional_positions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.functional_positions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.functional_positions.plural_label');
    }

    /**
     * Eager-load employee type relation to prevent N+1 queries.
     *
     * @return Builder<RefFunctionalPosition>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('employeeType');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_employee_type_id')
                ->label(__('academic.employee_references.functional_positions.fields.academic_position'))
                ->relationship('employeeType', 'name', static fn (Builder $query): Builder => $query->orderBy('code'))
                ->getOptionLabelFromRecordUsing(static fn (RefEmployeeType $record): string => sprintf('%s — %s', $record->code, $record->name))
                ->searchable()
                ->preload()
                ->native(false)
                ->required()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('academic.employee_references.functional_positions.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefFunctionalPosition::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
            TextInput::make('max_credits')
                ->label(__('academic.employee_references.functional_positions.fields.max_credits'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->required(),
            TextInput::make('name')
                ->label(__('academic.employee_references.functional_positions.fields.name'))
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('employeeType.name')
                    ->label(__('academic.employee_references.functional_positions.fields.academic_position'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('academic.employee_references.functional_positions.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.employee_references.functional_positions.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('max_credits')
                    ->label(__('academic.employee_references.functional_positions.fields.max_credits'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_employee_type_id')
                    ->label(__('academic.employee_references.functional_positions.fields.academic_position'))
                    ->relationship('employeeType', 'name', static fn (Builder $query): Builder => $query->orderBy('code'))
                    ->searchable()
                    ->preload()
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
            'index' => ManageFunctionalPositions::route('/'),
        ];
    }
}
