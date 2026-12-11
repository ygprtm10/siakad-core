<?php

namespace App\Filament\Resources\Academic\Students;

use App\Enums\StudentStatus;
use App\Filament\Resources\Academic\Students\Pages\EditStudent;
use App\Filament\Resources\Academic\Students\Pages\ListStudents;
use App\Filament\Resources\Academic\Students\Pages\ViewStudent;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Read-only Stage 2 resource for inspecting enrolled academic students created from Admission.
 */
class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.students.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.students.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.students.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admission.students.sections.academic'))
                ->columns(2)
                ->schema([
                    TextInput::make('nim')
                        ->label(__('admission.applicants.fields.nim'))
                        ->disabled(),
                    TextInput::make('full_name')
                        ->label(__('admission.applicants.fields.full_name'))
                        ->disabled(),
                    Select::make('study_program_id')
                        ->label(__('admission.curriculums.fields.study_program'))
                        ->relationship('studyProgram', 'name')
                        ->disabled(),
                    Select::make('curriculum_id')
                        ->label(__('admission.curriculums.label'))
                        ->relationship('curriculum', 'name')
                        ->disabled(),
                    Select::make('entry_period_id')
                        ->label(__('admission.students.fields.entry_period'))
                        ->relationship('entryPeriod', 'name')
                        ->disabled(),
                    Select::make('advisor_lecturer_id')
                        ->label(__('academic.students.fields.advisor_lecturer'))
                        ->options(static fn (): array => Lecturer::query()
                            ->withoutUnitScope()
                            ->where('is_active', true)
                            ->orderBy('full_name')
                            ->get()
                            ->mapWithKeys(static fn (Lecturer $lecturer): array => [
                                $lecturer->getKey() => $lecturer->display_name,
                            ])
                            ->all())
                        ->searchable()
                        ->nullable(),
                    Select::make('status')
                        ->label(__('admission.applicants.fields.status'))
                        ->options(StudentStatus::class)
                        ->required(),
                ]),
            Section::make(__('admission.students.sections.biodata'))
                ->columns(2)
                ->schema([
                    TextInput::make('national_id_number')
                        ->label(__('admission.applicants.fields.national_id_number'))
                        ->disabled(),
                    TextInput::make('mother_name')
                        ->label(__('admission.applicants.fields.mother_name'))
                        ->disabled(),
                    DatePicker::make('birth_date')
                        ->label(__('admission.applicants.fields.birth_date'))
                        ->disabled(),
                    TextInput::make('feeder_region_id')
                        ->label(__('admission.applicants.fields.feeder_region_id'))
                        ->disabled(),
                    TextInput::make('village')
                        ->label(__('admission.applicants.fields.village'))
                        ->disabled(),
                    Textarea::make('street_address')
                        ->label(__('admission.applicants.fields.street_address'))
                        ->columnSpanFull()
                        ->disabled(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nim')
                    ->label(__('admission.applicants.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.name')
                    ->label(__('admission.curriculums.fields.study_program'))
                    ->sortable(),
                TextColumn::make('curriculum.name')
                    ->label(__('admission.curriculums.label')),
                TextColumn::make('entryPeriod.name')
                    ->label(__('admission.students.fields.entry_period'))
                    ->sortable(),
                TextColumn::make('advisorLecturer.full_name')
                    ->label(__('academic.students.fields.advisor_lecturer'))
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('admission.applicants.fields.status'))
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('study_program_id')
                    ->label(__('admission.curriculums.fields.study_program'))
                    ->relationship('studyProgram', 'name')
                    ->preload(),
                SelectFilter::make('status')
                    ->label(__('admission.applicants.fields.status'))
                    ->options(StudentStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('print_transcript_pdf')
                    ->label(__('academic.actions.print_transcript_pdf'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(static fn (Student $record): string => route('documents.transcript.pdf', ['student' => $record->getKey()]))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'view' => ViewStudent::route('/{record}'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }
}
