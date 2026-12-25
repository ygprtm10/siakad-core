<?php

namespace App\Filament\Resources\Academic\CourseClasses;

use App\Enums\DayOfWeek;
use App\Filament\Resources\Academic\CourseClasses\Pages\CreateCourseClass;
use App\Filament\Resources\Academic\CourseClasses\Pages\EditCourseClass;
use App\Filament\Resources\Academic\CourseClasses\Pages\ListCourseClasses;
use App\Filament\Resources\Academic\CourseClasses\RelationManagers\LecturersRelationManager;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing offered course classes, schedules, room plotting, and teaching lecturers.
 */
class CourseClassResource extends Resource
{
    protected static ?string $model = CourseClass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 9;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.course_classes.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.course_classes.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.course_classes.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.course_classes.sections.class_info'))
                ->columns(2)
                ->schema([
                    Select::make('academic_period_id')
                        ->label(__('academic.fields.academic_period'))
                        ->relationship('academicPeriod', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('study_program_id')
                        ->label(__('academic.fields.study_program'))
                        ->relationship('studyProgram', 'name')
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(),
                    Select::make('course_id')
                        ->label(__('academic.courses.label'))
                        ->options(static function (Get $get): array {
                            $programId = $get('study_program_id');

                            return Course::query()
                                ->withoutUnitScope()
                                ->when($programId, static fn ($query) => $query->where('study_program_id', $programId))
                                ->where('is_active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(static fn (Course $course): array => [
                                    $course->getKey() => sprintf('%s — %s (%d SKS)', $course->code, $course->name, $course->total_credits),
                                ])
                                ->all();
                        })
                        ->searchable()
                        ->required(),
                    TextInput::make('name')
                        ->label(__('academic.course_classes.fields.name'))
                        ->placeholder('A / B / Reguler-1')
                        ->required()
                        ->maxLength(50),
                    TextInput::make('capacity')
                        ->label(__('academic.course_classes.fields.capacity'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(500)
                        ->default(40)
                        ->required(),
                    Toggle::make('is_active')
                        ->label(__('academic.fields.is_active'))
                        ->default(true),
                ]),
            Section::make(__('academic.course_classes.sections.schedule'))
                ->columns(4)
                ->schema([
                    Select::make('room_id')
                        ->label(__('academic.rooms.label'))
                        ->relationship('room', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Select::make('day_of_week')
                        ->label(__('academic.course_classes.fields.day_of_week'))
                        ->options(DayOfWeek::class)
                        ->nullable(),
                    TimePicker::make('start_time')
                        ->label(__('academic.course_classes.fields.start_time'))
                        ->seconds(false),
                    TimePicker::make('end_time')
                        ->label(__('academic.course_classes.fields.end_time'))
                        ->seconds(false),
                ]),
            Section::make(__('academic.course_classes.sections.grade_weights'))
                ->columns(4)
                ->schema([
                    TextInput::make('grade_weights.attendance')
                        ->label(__('academic.grades.components.attendance'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(10)
                        ->suffix('%'),
                    TextInput::make('grade_weights.assignment')
                        ->label(__('academic.grades.components.assignment'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(20)
                        ->suffix('%'),
                    TextInput::make('grade_weights.midterm')
                        ->label(__('academic.grades.components.midterm'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(30)
                        ->suffix('%'),
                    TextInput::make('grade_weights.final')
                        ->label(__('academic.grades.components.final'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(40)
                        ->suffix('%'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('academicPeriod.code')
                    ->label(__('academic.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name'))
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('studyProgram.code')
                    ->label(__('academic.fields.study_program'))
                    ->sortable(),
                TextColumn::make('room.code')
                    ->label(__('academic.rooms.label'))
                    ->placeholder('-'),
                TextColumn::make('schedule_label')
                    ->label(__('academic.course_classes.sections.schedule')),
                TextColumn::make('capacity')
                    ->label(__('academic.course_classes.fields.capacity'))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('academic.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
                SelectFilter::make('study_program_id')
                    ->label(__('academic.fields.study_program'))
                    ->relationship('studyProgram', 'name')
                    ->preload(),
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
            LecturersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseClasses::route('/'),
            'create' => CreateCourseClass::route('/create'),
            'edit' => EditCourseClass::route('/{record}/edit'),
        ];
    }
}
