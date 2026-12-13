<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Sub-navigation page managing Study Program Distributions (Program Studi) for a specific Registration Period.
 */
class ManageRegistrationPeriodStudyPrograms extends ManageRelatedRecords
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'studyProgramDistributions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.study_programs');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.sub_navigation.study_programs'), $this->getRecordTitle());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_study_program_id')
                ->label(__('spmb.program_distributions.fields.study_program'))
                ->options(static fn (): array => StudyProgram::query()
                    ->withoutUnitScope()
                    ->where('is_active', true)
                    ->orderBy('degree_level')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(static fn (StudyProgram $program): array => [
                        $program->getKey() => sprintf('%s - %s', $program->degree_level, $program->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackStudyProgram::class,
                    column: 'ref_study_program_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                        'admission_track_id',
                        $this->getOwnerRecord()->getKey(),
                    ),
                ),
            Select::make('ref_program_type_id')
                ->label(__('spmb.program_distributions.fields.choice_type'))
                ->relationship('programType', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                ->getOptionLabelFromRecordUsing(static fn (RefProgramType $record): string => $record->is_ipc
                    ? sprintf('%s — %s (IPC)', $record->code, $record->name)
                    : sprintf('%s — %s', $record->code, $record->name))
                ->searchable(['code', 'name'])
                ->preload()
                ->required(),
            TextInput::make('quota')
                ->label(__('spmb.program_distributions.fields.quota'))
                ->numeric()
                ->default(50)
                ->minValue(0)
                ->required(),
            TextInput::make('passing_grade')
                ->label(__('spmb.program_distributions.fields.passing_grade'))
                ->numeric()
                ->default(60.00)
                ->minValue(0)
                ->maxValue(100)
                ->step(0.01)
                ->required(),
            TextInput::make('nim_prefix')
                ->label(__('spmb.program_distributions.fields.nim_prefix'))
                ->maxLength(20),
            TextInput::make('nim_sequence_digits')
                ->label(__('spmb.program_distributions.fields.nim_sequence_digits'))
                ->numeric()
                ->default(3)
                ->minValue(1)
                ->maxValue(10)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn ($query) => $query->with(['studyProgram', 'programType']))
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('formatted_program_name')
                    ->label(__('spmb.program_distributions.columns.study_program'))
                    ->searchable(query: static fn ($query, string $search) => $query->whereHas(
                        'studyProgram',
                        static fn ($programQuery) => $programQuery->withoutUnitScope()->where('name', 'like', "%{$search}%"),
                    )),
                TextColumn::make('program_type_label')
                    ->label(__('spmb.program_distributions.columns.choice_type'))
                    ->state(static fn (AdmissionTrackStudyProgram $record): string => $record->programType?->name ?? (string) $record->choice_type)
                    ->badge(),
                TextColumn::make('quota')
                    ->label(__('spmb.program_distributions.columns.quota'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('passing_grade')
                    ->label(__('spmb.program_distributions.columns.passing_grade'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->sortable(),
                TextColumn::make('nim_prefix')
                    ->label(__('spmb.program_distributions.columns.nim_prefix'))
                    ->placeholder('-'),
                TextColumn::make('nim_sequence_digits')
                    ->label(__('spmb.program_distributions.columns.nim_sequence_digits'))
                    ->numeric(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.program_distributions.actions.create')),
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
}
