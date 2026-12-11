<?php

namespace App\Filament\Resources\Academic\FinalProjects\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only admin view of thesis supervision session dates and notes.
 */
class LogsRelationManager extends RelationManager
{
    protected static string $relationship = 'logs';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('academic.final_projects.relations.logs');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('guidance_date', 'desc')
            ->columns([
                TextColumn::make('guidance_date')
                    ->label(__('academic.final_projects.fields.guidance_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('lecturer.full_name')
                    ->label(__('academic.lecturers.label')),
                TextColumn::make('notes')
                    ->label(__('academic.final_projects.fields.guidance_notes'))
                    ->wrap(),
                IconColumn::make('is_verified')
                    ->label(__('academic.final_projects.fields.is_verified'))
                    ->boolean(),
            ]);
    }
}
