<?php

namespace App\Filament\Resources\Academic\GradeScales;

use App\Filament\Resources\Academic\GradeScales\Pages\CreateGradeScale;
use App\Filament\Resources\Academic\GradeScales\Pages\EditGradeScale;
use App\Filament\Resources\Academic\GradeScales\Pages\ListGradeScales;
use App\Models\Academic\GradeScale;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Filament resource for managing config-driven grading scales (letter grades, grade points, passing thresholds).
 */
class GradeScaleResource extends Resource
{
    protected static ?string $model = GradeScale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.grade_scales.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.grade_scales.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.grade_scales.plural_label');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasFullUnitAccess()) {
            $scopedIds = $user->assignedStudyProgramIds();

            $query->where(static function (Builder $builder) use ($scopedIds): void {
                $builder->whereNull('study_program_id')
                    ->orWhereIn('study_program_id', $scopedIds);
            });
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('study_program_id')
                ->label(__('academic.grade_scales.fields.study_program'))
                ->relationship('studyProgram', 'name')
                ->searchable()
                ->preload()
                ->nullable()
                ->helperText(__('academic.grade_scales.fields.study_program_helper')),
            TextInput::make('grade_letter')
                ->label(__('academic.grade_scales.fields.grade_letter'))
                ->required()
                ->maxLength(5),
            TextInput::make('min_score')
                ->label(__('academic.grade_scales.fields.min_score'))
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->step(0.01)
                ->required(),
            TextInput::make('max_score')
                ->label(__('academic.grade_scales.fields.max_score'))
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->step(0.01)
                ->required(),
            TextInput::make('grade_point')
                ->label(__('academic.grade_scales.fields.grade_point'))
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->step(0.01)
                ->required(),
            Toggle::make('is_passing')
                ->label(__('academic.grade_scales.fields.is_passing'))
                ->default(true),
            Toggle::make('is_active')
                ->label(__('academic.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('min_score', 'desc')
            ->columns([
                TextColumn::make('studyProgram.name')
                    ->label(__('academic.grade_scales.fields.study_program'))
                    ->placeholder(__('academic.grade_scales.institutional_default')),
                TextColumn::make('grade_letter')
                    ->label(__('academic.grade_scales.fields.grade_letter'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('min_score')
                    ->label(__('academic.grade_scales.fields.min_score'))
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('max_score')
                    ->label(__('academic.grade_scales.fields.max_score'))
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('grade_point')
                    ->label(__('academic.grade_scales.fields.grade_point'))
                    ->numeric(2)
                    ->sortable(),
                IconColumn::make('is_passing')
                    ->label(__('academic.grade_scales.fields.is_passing'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('academic.fields.is_active'))
                    ->boolean(),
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
            'index' => ListGradeScales::route('/'),
            'create' => CreateGradeScale::route('/create'),
            'edit' => EditGradeScale::route('/{record}/edit'),
        ];
    }
}
