<?php

namespace App\Filament\Resources\Reference\StudyPrograms;

use App\Filament\Resources\Reference\StudyPrograms\Pages\CreateStudyProgram;
use App\Filament\Resources\Reference\StudyPrograms\Pages\EditStudyProgram;
use App\Filament\Resources\Reference\StudyPrograms\Pages\ListStudyPrograms;
use App\Models\Reference\StudyProgram;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing study programs (ref_study_programs), automatically unit-scoped.
 */
class StudyProgramResource extends Resource
{
    protected static ?string $model = StudyProgram::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('reference.study_programs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('reference.study_programs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reference.study_programs.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('faculty_id')
                ->label(__('reference.study_programs.fields.faculty'))
                ->relationship('faculty', 'name')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('code')
                ->label(__('reference.study_programs.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('reference.study_programs.fields.name'))
                ->required()
                ->maxLength(150),
            Select::make('degree_level')
                ->label(__('reference.study_programs.fields.degree_level'))
                ->options([
                    'D3' => __('reference.degree_levels.D3'),
                    'D4' => __('reference.degree_levels.D4'),
                    'S1' => __('reference.degree_levels.S1'),
                    'S2' => __('reference.degree_levels.S2'),
                    'S3' => __('reference.degree_levels.S3'),
                    'Profesi' => __('reference.degree_levels.Profesi'),
                ])
                ->required(),
            TextInput::make('accreditation')
                ->label(__('reference.study_programs.fields.accreditation'))
                ->maxLength(30),
            TextInput::make('feeder_id')
                ->label(__('reference.study_programs.fields.feeder_id'))
                ->maxLength(36)
                ->unique(ignoreRecord: true),
            Toggle::make('is_active')
                ->label(__('reference.study_programs.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('reference.study_programs.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('reference.study_programs.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('faculty.name')
                    ->label(__('reference.study_programs.fields.faculty'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('degree_level')
                    ->label(__('reference.study_programs.fields.degree_level'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('accreditation')
                    ->label(__('reference.study_programs.fields.accreditation'))
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label(__('reference.study_programs.fields.is_active'))
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('faculty_id')
                    ->label(__('reference.study_programs.fields.faculty'))
                    ->relationship('faculty', 'name')
                    ->preload(),
                SelectFilter::make('degree_level')
                    ->label(__('reference.study_programs.fields.degree_level'))
                    ->options([
                        'D3' => __('reference.degree_levels.D3'),
                        'D4' => __('reference.degree_levels.D4'),
                        'S1' => __('reference.degree_levels.S1'),
                        'S2' => __('reference.degree_levels.S2'),
                        'S3' => __('reference.degree_levels.S3'),
                        'Profesi' => __('reference.degree_levels.Profesi'),
                    ]),
                TernaryFilter::make('is_active')
                    ->label(__('reference.study_programs.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ListStudyPrograms::route('/'),
            'create' => CreateStudyProgram::route('/create'),
            'edit' => EditStudyProgram::route('/{record}/edit'),
        ];
    }
}
