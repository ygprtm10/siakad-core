<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\RankGrades;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\RankGrades\Pages\ManageRankGrades;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\RefRankGrade;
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
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing employee rank grades (Golongan/Pangkat / ms-golpangkat).
 */
class RankGradeResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefRankGrade::class;

    protected static ?string $slug = 'ms-golpangkat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookmarkSquare;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.rank_grades.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.rank_grades.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.rank_grades.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('rank_code')
                ->label(__('academic.employee_references.rank_grades.fields.rank_code'))
                ->required()
                ->maxLength(15)
                ->unique(table: RefRankGrade::class, column: 'rank_code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.employee_references.rank_grades.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('sort_order')
                ->label(__('academic.employee_references.rank_grades.fields.sort_order'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(static fn (): int => RefRankGrade::nextSortOrder())
                ->dehydrateStateUsing(static fn (mixed $state): int => filled($state) ? (int) $state : RefRankGrade::nextSortOrder())
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(static fn (Builder $query, string $direction): Builder => $query
                ->orderBy('sort_order', $direction)
                ->orderBy('rank_code', $direction))
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('rank_code')
                    ->label(__('academic.employee_references.rank_grades.fields.rank_code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.employee_references.rank_grades.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label(__('academic.employee_references.rank_grades.fields.sort_order'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            'index' => ManageRankGrades::route('/'),
        ];
    }
}
