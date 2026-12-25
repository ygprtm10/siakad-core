<?php

namespace App\Filament\Resources\Academic\CourseClasses\RelationManagers;

use App\Models\Academic\Lecturer;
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
 * Assigns teaching lecturers and SKS credit allocation to a course class.
 */
class LecturersRelationManager extends RelationManager
{
    protected static string $relationship = 'classLecturers';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('academic.course_classes.relations.lecturers');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('lecturer_id')
                ->label(__('academic.lecturers.label'))
                ->options(static fn (): array => Lecturer::query()
                    ->withoutUnitScope()
                    ->where('is_active', true)
                    ->orderBy('full_name')
                    ->get()
                    ->mapWithKeys(static fn (Lecturer $lecturer): array => [
                        $lecturer->getKey() => sprintf('%s (%s)', $lecturer->display_name, $lecturer->nidn ?? $lecturer->nuptk ?? '-'),
                    ])
                    ->all())
                ->searchable()
                ->required(),
            Toggle::make('is_primary')
                ->label(__('academic.course_classes.fields.is_primary'))
                ->default(true),
            TextInput::make('credit_allocation')
                ->label(__('academic.course_classes.fields.credit_allocation'))
                ->numeric()
                ->minValue(0)
                ->maxValue(12)
                ->step(0.5)
                ->default(3.00)
                ->required(),
            TextInput::make('planned_meetings')
                ->label(__('academic.course_classes.fields.planned_meetings'))
                ->numeric()
                ->minValue(1)
                ->maxValue(32)
                ->default(16)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('lecturer.full_name')
                    ->label(__('academic.lecturers.label'))
                    ->formatStateUsing(static fn ($record): string => $record->lecturer?->display_name ?? '-'),
                TextColumn::make('lecturer.nidn')
                    ->label(__('academic.lecturers.fields.nidn'))
                    ->placeholder('-'),
                IconColumn::make('is_primary')
                    ->label(__('academic.course_classes.fields.is_primary'))
                    ->boolean(),
                TextColumn::make('credit_allocation')
                    ->label(__('academic.course_classes.fields.credit_allocation'))
                    ->numeric(2),
                TextColumn::make('planned_meetings')
                    ->label(__('academic.course_classes.fields.planned_meetings')),
                TextColumn::make('actual_meetings')
                    ->label(__('academic.course_classes.fields.actual_meetings')),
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
