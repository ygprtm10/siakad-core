<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SchoolSubjects;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\SchoolSubjects\Pages\ManageSchoolSubjects;
use App\Filament\Spmb\Clusters\SelectionReferenceCluster;
use App\Models\Reference\RefSchoolSubject;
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
 * Modal-driven master reference resource for SPMB School Subjects (Mata Pelajaran)
 * inside the Selection Reference cluster.
 */
class SchoolSubjectResource extends Resource
{
    protected static ?string $cluster = SelectionReferenceCluster::class;

    protected static ?string $model = RefSchoolSubject::class;

    protected static ?string $slug = 'school-subjects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection_references.school_subjects.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection_references.school_subjects.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection_references.school_subjects.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.selection_references.school_subjects.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefSchoolSubject::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.selection_references.school_subjects.fields.name'))
                ->required()
                ->maxLength(120),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.selection_references.school_subjects.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.selection_references.school_subjects.fields.name'))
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchoolSubjects::route('/'),
        ];
    }
}
