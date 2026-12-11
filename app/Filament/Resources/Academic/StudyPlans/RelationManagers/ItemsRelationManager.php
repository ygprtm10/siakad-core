<?php

namespace App\Filament\Resources\Academic\StudyPlans\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only list of courses, classes, and grades belonging to a Study Plan (KRS).
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('academic.study_plans.relations.items');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code')),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name')),
                TextColumn::make('courseClass.name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('credits')
                    ->label(__('academic.courses.fields.total_credits')),
                TextColumn::make('numeric_score')
                    ->label(__('academic.grades.fields.numeric_score'))
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('grade_letter')
                    ->label(__('academic.grades.fields.grade_letter'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('grade_point')
                    ->label(__('academic.grades.fields.grade_point'))
                    ->numeric(2)
                    ->placeholder('-'),
                IconColumn::make('is_grade_locked')
                    ->label(__('academic.grades.fields.is_locked'))
                    ->boolean(),
            ]);
    }
}
