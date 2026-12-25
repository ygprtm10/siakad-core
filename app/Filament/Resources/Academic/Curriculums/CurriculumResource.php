<?php

namespace App\Filament\Resources\Academic\Curriculums;

use App\Filament\Resources\Academic\Curriculums\Pages\CreateCurriculum;
use App\Filament\Resources\Academic\Curriculums\Pages\EditCurriculum;
use App\Filament\Resources\Academic\Curriculums\Pages\ListCurriculums;
use App\Filament\Resources\Academic\Curriculums\RelationManagers\CoursesRelationManager;
use App\Models\Academic\Curriculum;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing academic curriculums per study program and period.
 */
class CurriculumResource extends Resource
{
    protected static ?string $model = Curriculum::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.curriculums.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.curriculums.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.curriculums.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('study_program_id')
                ->label(__('admission.curriculums.fields.study_program'))
                ->relationship('studyProgram', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('academic_period_id')
                ->label(__('admission.curriculums.fields.academic_period'))
                ->relationship('academicPeriod', 'name')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('code')
                ->label(__('admission.curriculums.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('admission.curriculums.fields.name'))
                ->required()
                ->maxLength(150),
            TextInput::make('total_credits_required')
                ->label(__('admission.curriculums.fields.total_credits_required'))
                ->numeric()
                ->default(144)
                ->required(),
            TextInput::make('mandatory_credits')
                ->label(__('admission.curriculums.fields.mandatory_credits'))
                ->numeric()
                ->default(120)
                ->required(),
            TextInput::make('elective_credits')
                ->label(__('admission.curriculums.fields.elective_credits'))
                ->numeric()
                ->default(24)
                ->required(),
            Toggle::make('is_active')
                ->label(__('admission.curriculums.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('admission.curriculums.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admission.curriculums.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.name')
                    ->label(__('admission.curriculums.fields.study_program'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicPeriod.name')
                    ->label(__('admission.curriculums.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('total_credits_required')
                    ->label(__('admission.curriculums.fields.total_credits_required'))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('admission.curriculums.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('study_program_id')
                    ->label(__('admission.curriculums.fields.study_program'))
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
            CoursesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurriculums::route('/'),
            'create' => CreateCurriculum::route('/create'),
            'edit' => EditCurriculum::route('/{record}/edit'),
        ];
    }
}
