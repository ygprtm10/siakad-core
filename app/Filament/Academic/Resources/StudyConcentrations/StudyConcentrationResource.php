<?php

namespace App\Filament\Academic\Resources\StudyConcentrations;

use App\Filament\Academic\Resources\StudyConcentrations\Pages\ManageStudyConcentrations;
use App\Models\Reference\RefStudyConcentration;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing study program concentrations (Konsentrasi / ms-bidangstudi).
 */
class StudyConcentrationResource extends Resource
{
    protected static ?string $model = RefStudyConcentration::class;

    protected static ?string $slug = 'ms-bidangstudi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookmarkSquare;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.university_profile.nav_parent');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.concentrations.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.concentrations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.concentrations.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_study_program_id')
                ->label(__('academic.higher_education.concentrations.fields.study_program'))
                ->options(static fn (): array => StudyProgram::query()
                    ->withoutUnitScope()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (StudyProgram $program): array => [
                        (int) $program->getKey() => $program->formatted_name,
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->native(false)
                ->required()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('academic.higher_education.concentrations.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(
                    table: RefStudyConcentration::class,
                    column: 'code',
                    ignoreRecord: true,
                    modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                        ->where('ref_study_program_id', $get('ref_study_program_id')),
                ),
            TextInput::make('name')
                ->label(__('academic.higher_education.concentrations.fields.name'))
                ->required()
                ->maxLength(150),
            TextInput::make('name_en')
                ->label(__('academic.higher_education.concentrations.fields.name_en'))
                ->maxLength(150)
                ->columnSpanFull(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.concentrations.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('studyProgram.name')
                    ->label(__('academic.higher_education.concentrations.fields.study_program'))
                    ->formatStateUsing(static fn (?string $state, RefStudyConcentration $record): string => $record->studyProgram?->formatted_name ?? (string) $state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('academic.higher_education.concentrations.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.concentrations.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(__('academic.higher_education.concentrations.fields.name_en'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_study_program_id')
                    ->label(__('academic.higher_education.concentrations.fields.study_program'))
                    ->options(static fn (): array => StudyProgram::query()
                        ->withoutUnitScope()
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(static fn (StudyProgram $program): array => [
                            (int) $program->getKey() => $program->formatted_name,
                        ])
                        ->all())
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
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
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudyConcentrations::route('/'),
        ];
    }
}
