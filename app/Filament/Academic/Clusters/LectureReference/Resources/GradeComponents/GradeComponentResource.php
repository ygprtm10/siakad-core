<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\GradeComponents;

use App\Filament\Academic\Clusters\LectureReference\Resources\GradeComponents\Pages\ManageGradeComponents;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Models\Reference\RefGradeComponent;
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
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perkuliahan
 * for managing grade components (Unsur Nilai / ms-refnilai).
 */
class GradeComponentResource extends Resource
{
    protected static ?string $cluster = LectureReferenceCluster::class;

    protected static ?string $model = RefGradeComponent::class;

    protected static ?string $slug = 'ms-refnilai';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.grade_components.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecture_references.grade_components.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecture_references.grade_components.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.lecture_references.grade_components.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefGradeComponent::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
            TextInput::make('short_name')
                ->label(__('academic.lecture_references.grade_components.fields.short_name'))
                ->maxLength(30)
                ->nullable(),
            TextInput::make('name')
                ->label(__('academic.lecture_references.grade_components.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            Select::make('component_group')
                ->label(__('academic.lecture_references.grade_components.fields.component_group'))
                ->options(RefGradeComponent::componentGroupOptions())
                ->searchable()
                ->nullable(),
            Select::make('evaluation_method')
                ->label(__('academic.lecture_references.grade_components.fields.evaluation_method'))
                ->options(RefGradeComponent::evaluationMethodOptions())
                ->searchable()
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.lecture_references.grade_components.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.lecture_references.grade_components.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('short_name')
                    ->label(__('academic.lecture_references.grade_components.fields.short_name'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('component_group')
                    ->label(__('academic.lecture_references.grade_components.fields.component_group'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('evaluation_method')
                    ->label(__('academic.lecture_references.grade_components.fields.evaluation_method'))
                    ->placeholder('-')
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
                        ->label(__('academic.lecture_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGradeComponents::route('/'),
        ];
    }
}
