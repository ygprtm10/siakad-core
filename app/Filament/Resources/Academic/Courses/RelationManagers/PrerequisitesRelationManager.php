<?php

namespace App\Filament\Resources\Academic\Courses\RelationManagers;

use App\Models\Academic\Course;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Icons\Heroicon;

/**
 * Manages prerequisite course requirements and minimum passing grade points for a course.
 */
class PrerequisitesRelationManager extends RelationManager
{
    protected static string $relationship = 'prerequisiteRules';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('academic.courses.relations.prerequisites');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('prerequisite_course_id')
                ->label(__('academic.courses.fields.prerequisite_course'))
                ->options(function (): array {
                    /** @var Course $owner */
                    $owner = $this->getOwnerRecord();

                    return Course::query()
                        ->withoutUnitScope()
                        ->where('study_program_id', $owner->study_program_id)
                        ->whereKeyNot($owner->getKey())
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(static fn (Course $course): array => [
                            $course->getKey() => sprintf('%s — %s', $course->code, $course->name),
                        ])
                        ->all();
                })
                ->searchable()
                ->required(),
            TextInput::make('min_grade_point')
                ->label(__('academic.courses.fields.min_grade_point'))
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.01)
                ->default(2.00)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prerequisiteCourse.code')
                    ->label(__('academic.courses.fields.code'))
                    ->sortable(),
                TextColumn::make('prerequisiteCourse.name')
                    ->label(__('academic.courses.fields.name')),
                TextColumn::make('min_grade_point')
                    ->label(__('academic.courses.fields.min_grade_point'))
                    ->numeric(2),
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
