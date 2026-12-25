<?php

namespace App\Filament\Resources\Academic\Curriculums\RelationManagers;

use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Icons\Heroicon;

/**
 * Manages courses assigned to a curriculum along with their recommended semester and mandatory flag.
 */
class CoursesRelationManager extends RelationManager
{
    protected static string $relationship = 'curriculumCourses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('academic.curriculums.relations.courses');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('course_id')
                ->label(__('academic.courses.label'))
                ->options(function (): array {
                    /** @var Curriculum $owner */
                    $owner = $this->getOwnerRecord();

                    return Course::query()
                        ->withoutUnitScope()
                        ->where('study_program_id', $owner->study_program_id)
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(static fn (Course $course): array => [
                            $course->getKey() => sprintf('%s — %s (%d SKS)', $course->code, $course->name, $course->total_credits),
                        ])
                        ->all();
                })
                ->searchable()
                ->required(),
            TextInput::make('semester_number')
                ->label(__('academic.curriculums.fields.semester_number'))
                ->numeric()
                ->minValue(1)
                ->maxValue(14)
                ->default(1)
                ->required(),
            Toggle::make('is_mandatory')
                ->label(__('academic.curriculums.fields.is_mandatory'))
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('semester_number')
                    ->label(__('academic.curriculums.fields.semester_number'))
                    ->sortable(),
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name'))
                    ->searchable(),
                TextColumn::make('course.total_credits')
                    ->label(__('academic.courses.fields.total_credits')),
                IconColumn::make('is_mandatory')
                    ->label(__('academic.curriculums.fields.is_mandatory'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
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
            ]);
    }
}
