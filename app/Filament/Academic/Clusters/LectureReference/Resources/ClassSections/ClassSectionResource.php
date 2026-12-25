<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\ClassSections;

use App\Filament\Academic\Clusters\LectureReference\Resources\ClassSections\Pages\ManageClassSections;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Models\Reference\RefClassSection;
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
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perkuliahan
 * for managing class sections (Kelas Perkuliahan / ms-kelasperkuliahan), distinct from physical
 * classrooms (Ruang Kuliah / ref_classrooms).
 */
class ClassSectionResource extends Resource
{
    protected static ?string $cluster = LectureReferenceCluster::class;

    protected static ?string $model = RefClassSection::class;

    protected static ?string $slug = 'ms-kelasperkuliahan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.class_sections.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecture_references.class_sections.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecture_references.class_sections.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.lecture_references.class_sections.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefClassSection::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.lecture_references.class_sections.fields.name'))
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
                    ->label(__('academic.lecture_references.class_sections.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.lecture_references.class_sections.fields.name'))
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
            'index' => ManageClassSections::route('/'),
        ];
    }
}
