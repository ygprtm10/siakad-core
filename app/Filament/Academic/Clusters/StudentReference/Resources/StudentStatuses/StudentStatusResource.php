<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\StudentStatuses;

use App\Filament\Academic\Clusters\StudentReference\Resources\StudentStatuses\Pages\ManageStudentStatuses;
use App\Filament\Academic\Clusters\StudentReferenceCluster;
use App\Models\Reference\RefStudentStatus;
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
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Mahasiswa
 * for managing student statuses (Status Mahasiswa / ms-statusmhs).
 */
class StudentStatusResource extends Resource
{
    protected static ?string $cluster = StudentReferenceCluster::class;

    protected static ?string $model = RefStudentStatus::class;

    protected static ?string $slug = 'ms-statusmhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.student_references.student_statuses.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.student_references.student_statuses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.student_references.student_statuses.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.student_references.student_statuses.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefStudentStatus::class, column: 'code', ignoreRecord: true)
                ->disabled(static fn (?RefStudentStatus $record): bool => (bool) $record?->is_system)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state))),
            TextInput::make('name')
                ->label(__('academic.student_references.student_statuses.fields.name'))
                ->required()
                ->maxLength(120),
            Checkbox::make('can_be_requested')
                ->label(__('academic.student_references.student_statuses.fields.can_be_requested'))
                ->default(false),
            Checkbox::make('is_active')
                ->label(__('academic.student_references.student_statuses.fields.is_active'))
                ->default(true),
            Checkbox::make('is_attending_lecture')
                ->label(__('academic.student_references.student_statuses.fields.is_attending_lecture'))
                ->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->defaultPaginationPageOption(25)
            ->checkIfRecordIsSelectableUsing(static fn (Model $record): bool => ! (bool) $record->getAttribute('is_system'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.student_references.student_statuses.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.student_references.student_statuses.fields.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('can_be_requested')
                    ->label(__('academic.student_references.student_statuses.fields.can_be_requested'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('academic.student_references.student_statuses.fields.is_active'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_attending_lecture')
                    ->label(__('academic.student_references.student_statuses.fields.is_attending_lecture'))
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
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->visible(static fn (RefStudentStatus $record): bool => ! $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.student_references.actions.delete'))
                        ->action(static function (Collection $records): void {
                            $records
                                ->reject(static fn (RefStudentStatus $record): bool => $record->is_system)
                                ->each(static fn (RefStudentStatus $record): ?bool => $record->delete());
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudentStatuses::route('/'),
        ];
    }
}
