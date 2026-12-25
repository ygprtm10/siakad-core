<?php

namespace App\Filament\Resources\Academic\Courses;

use App\Enums\CourseType;
use App\Filament\Resources\Academic\Courses\Pages\CreateCourse;
use App\Filament\Resources\Academic\Courses\Pages\EditCourse;
use App\Filament\Resources\Academic\Courses\Pages\ListCourses;
use App\Filament\Resources\Academic\Courses\RelationManagers\PrerequisitesRelationManager;
use App\Models\Academic\Course;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing academic courses and their prerequisites per study program.
 */
class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookmarkSquare;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.courses.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.courses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.courses.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.courses.sections.details'))
                ->columns(2)
                ->schema([
                    Select::make('study_program_id')
                        ->label(__('academic.fields.study_program'))
                        ->relationship('studyProgram', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('code')
                        ->label(__('academic.courses.fields.code'))
                        ->required()
                        ->maxLength(30),
                    TextInput::make('name')
                        ->label(__('academic.courses.fields.name'))
                        ->required()
                        ->maxLength(150)
                        ->columnSpanFull(),
                    TextInput::make('theory_credits')
                        ->label(__('academic.courses.fields.theory_credits'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(12)
                        ->default(2)
                        ->required(),
                    TextInput::make('practice_credits')
                        ->label(__('academic.courses.fields.practice_credits'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(12)
                        ->default(1)
                        ->required(),
                    Select::make('course_type')
                        ->label(__('academic.courses.fields.course_type'))
                        ->options(CourseType::class)
                        ->default(CourseType::Mandatory)
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('academic.fields.is_active'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.courses.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.courses.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.name')
                    ->label(__('academic.fields.study_program'))
                    ->sortable(),
                TextColumn::make('total_credits')
                    ->label(__('academic.courses.fields.total_credits'))
                    ->sortable(),
                TextColumn::make('course_type')
                    ->label(__('academic.courses.fields.course_type'))
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(__('academic.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('study_program_id')
                    ->label(__('academic.fields.study_program'))
                    ->relationship('studyProgram', 'name')
                    ->preload(),
                SelectFilter::make('course_type')
                    ->label(__('academic.courses.fields.course_type'))
                    ->options(CourseType::class),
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

    public static function getRelations(): array
    {
        return [
            PrerequisitesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }
}
