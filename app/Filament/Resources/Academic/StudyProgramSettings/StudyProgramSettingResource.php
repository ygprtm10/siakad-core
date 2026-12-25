<?php

namespace App\Filament\Resources\Academic\StudyProgramSettings;

use App\Filament\Resources\Academic\StudyProgramSettings\Pages\CreateStudyProgramSetting;
use App\Filament\Resources\Academic\StudyProgramSettings\Pages\EditStudyProgramSetting;
use App\Filament\Resources\Academic\StudyProgramSettings\Pages\ListStudyProgramSettings;
use App\Models\Academic\Curriculum;
use App\Models\Academic\StudyProgramSetting;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource for configuring default new-student curriculums per study program and period.
 */
class StudyProgramSettingResource extends Resource
{
    protected static ?string $model = StudyProgramSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.study_program_settings.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.study_program_settings.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.study_program_settings.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('study_program_id')
                ->label(__('admission.study_program_settings.fields.study_program'))
                ->relationship('studyProgram', 'name')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(static fn (Set $set): mixed => $set('default_new_student_curriculum_id', null))
                ->required(),
            Select::make('academic_period_id')
                ->label(__('admission.study_program_settings.fields.academic_period'))
                ->relationship('academicPeriod', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('default_new_student_curriculum_id')
                ->label(__('admission.study_program_settings.fields.default_curriculum'))
                ->options(static function (Get $get): array {
                    $programId = $get('study_program_id');

                    if (! $programId) {
                        return [];
                    }

                    return Curriculum::query()
                        ->withoutUnitScope()
                        ->where('study_program_id', $programId)
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studyProgram.name')
                    ->label(__('admission.study_program_settings.fields.study_program'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicPeriod.name')
                    ->label(__('admission.study_program_settings.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('defaultNewStudentCurriculum.name')
                    ->label(__('admission.study_program_settings.fields.default_curriculum'))
                    ->placeholder('-'),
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
            'index' => ListStudyProgramSettings::route('/'),
            'create' => CreateStudyProgramSetting::route('/create'),
            'edit' => EditStudyProgramSetting::route('/{record}/edit'),
        ];
    }
}
