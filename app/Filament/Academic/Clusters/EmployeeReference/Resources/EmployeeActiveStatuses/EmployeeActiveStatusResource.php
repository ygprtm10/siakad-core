<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeActiveStatuses;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\EmployeeActiveStatuses\Pages\ManageEmployeeActiveStatuses;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\RefEmployeeActiveStatus;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing employee active statuses (Status Keaktifan / ms-statusaktif).
 */
class EmployeeActiveStatusResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefEmployeeActiveStatus::class;

    protected static ?string $slug = 'ms-statusaktif';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.active_statuses.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.active_statuses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.active_statuses.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.employee_references.active_statuses.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefEmployeeActiveStatus::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.employee_references.active_statuses.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            Checkbox::make('is_exit_status')
                ->label(__('academic.employee_references.active_statuses.fields.is_exit_status'))
                ->default(false)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->defaultPaginationPageOption(25)
            ->checkIfRecordIsSelectableUsing(
                static fn (Model $record): bool => ! (bool) $record->getAttribute('is_system'),
            )
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.employee_references.active_statuses.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.employee_references.active_statuses.fields.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_exit_status')
                    ->label(__('academic.employee_references.active_statuses.fields.is_exit_status'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->visible(static fn (RefEmployeeActiveStatus $record): bool => ! $record->is_system),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->visible(static fn (RefEmployeeActiveStatus $record): bool => ! $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.employee_references.actions.delete'))
                        ->action(static function (Collection $records): void {
                            $records
                                ->reject(static fn (RefEmployeeActiveStatus $record): bool => $record->is_system)
                                ->each(static fn (RefEmployeeActiveStatus $record): ?bool => $record->delete());
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEmployeeActiveStatuses::route('/'),
        ];
    }
}
