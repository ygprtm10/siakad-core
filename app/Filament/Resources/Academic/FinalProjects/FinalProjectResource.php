<?php

namespace App\Filament\Resources\Academic\FinalProjects;

use App\Enums\FinalProjectStatus;
use App\Exceptions\AcademicException;
use App\Filament\Resources\Academic\FinalProjects\Pages\CreateFinalProject;
use App\Filament\Resources\Academic\FinalProjects\Pages\EditFinalProject;
use App\Filament\Resources\Academic\FinalProjects\Pages\ListFinalProjects;
use App\Filament\Resources\Academic\FinalProjects\Pages\ViewFinalProject;
use App\Filament\Resources\Academic\FinalProjects\RelationManagers\LogsRelationManager;
use App\Models\Academic\FinalProject;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\FinalProjectService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Admin resource for compact thesis / final project administration: title approval,
 * supervisor/examiner plotting, and defense grade recording, scoped by study program unit scope.
 */
class FinalProjectResource extends Resource
{
    protected static ?string $model = FinalProject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 13;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.final_projects.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.final_projects.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.final_projects.plural_label');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'student.studyProgram',
            'academicPeriod',
            'firstSupervisor',
            'secondSupervisor',
            'firstExaminer',
            'secondExaminer',
        ]);

        $user = Auth::user();

        if ($user instanceof User && ! $user->hasFullUnitAccess()) {
            $scopedIds = $user->assignedStudyProgramIds();

            $query->whereHas('student', static function (Builder $studentQuery) use ($scopedIds): void {
                $studentQuery->withoutUnitScope()->whereIn('study_program_id', $scopedIds);
            });
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.final_projects.sections.proposal'))
                ->columns(2)
                ->schema([
                    Select::make('student_id')
                        ->label(__('admission.students.label'))
                        ->options(static fn (): array => Student::query()
                            ->orderBy('nim')
                            ->get()
                            ->mapWithKeys(static fn (Student $student): array => [
                                $student->getKey() => sprintf('%s — %s', $student->nim, $student->full_name),
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                    Select::make('academic_period_id')
                        ->label(__('academic.fields.academic_period'))
                        ->relationship('academicPeriod', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('title')
                        ->label(__('academic.final_projects.fields.title'))
                        ->required()
                        ->maxLength(500)
                        ->columnSpanFull(),
                    Textarea::make('abstract')
                        ->label(__('academic.final_projects.fields.abstract'))
                        ->rows(3)
                        ->columnSpanFull(),
                    Select::make('status')
                        ->label(__('academic.final_projects.fields.status'))
                        ->options(FinalProjectStatus::class)
                        ->default(FinalProjectStatus::Proposed)
                        ->required(),
                    Textarea::make('rejection_note')
                        ->label(__('academic.final_projects.fields.rejection_note'))
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
            Section::make(__('academic.final_projects.sections.plotting'))
                ->columns(2)
                ->schema([
                    Select::make('first_supervisor_id')
                        ->label(__('academic.final_projects.fields.first_supervisor'))
                        ->options(static fn (): array => self::activeLecturerOptions())
                        ->searchable()
                        ->nullable(),
                    Select::make('second_supervisor_id')
                        ->label(__('academic.final_projects.fields.second_supervisor'))
                        ->options(static fn (): array => self::activeLecturerOptions())
                        ->searchable()
                        ->nullable(),
                    Select::make('first_examiner_id')
                        ->label(__('academic.final_projects.fields.first_examiner'))
                        ->options(static fn (): array => self::activeLecturerOptions())
                        ->searchable()
                        ->nullable(),
                    Select::make('second_examiner_id')
                        ->label(__('academic.final_projects.fields.second_examiner'))
                        ->options(static fn (): array => self::activeLecturerOptions())
                        ->searchable()
                        ->nullable(),
                ]),
            Section::make(__('academic.final_projects.sections.defense'))
                ->columns(4)
                ->schema([
                    DatePicker::make('defense_date')
                        ->label(__('academic.final_projects.fields.defense_date')),
                    TextInput::make('final_score')
                        ->label(__('academic.final_projects.fields.final_score'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100),
                    TextInput::make('grade_letter')
                        ->label(__('academic.grades.fields.grade_letter'))
                        ->disabled(),
                    TextInput::make('grade_point')
                        ->label(__('academic.grades.fields.grade_point'))
                        ->disabled(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('academicPeriod.code')
                    ->label(__('academic.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('student.nim')
                    ->label(__('admission.applicants.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable(),
                TextColumn::make('title')
                    ->label(__('academic.final_projects.fields.title'))
                    ->limit(55)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('firstSupervisor.full_name')
                    ->label(__('academic.final_projects.fields.first_supervisor'))
                    ->placeholder('-'),
                TextColumn::make('final_score')
                    ->label(__('academic.final_projects.fields.final_score'))
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('grade_letter')
                    ->label(__('academic.grades.fields.grade_letter'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('academic.final_projects.fields.status'))
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
                SelectFilter::make('status')
                    ->label(__('academic.final_projects.fields.status'))
                    ->options(FinalProjectStatus::class),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                Action::make('approve_and_plot')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.approve_and_plot_thesis'))
                    ->label(__('academic.actions.approve_and_plot_thesis'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->color('success')
                    ->visible(static fn (FinalProject $record): bool => $record->status !== FinalProjectStatus::Passed)
                    ->form(static fn (FinalProject $record): array => [
                        Select::make('first_supervisor_id')
                            ->label(__('academic.final_projects.fields.first_supervisor'))
                            ->options(static fn (): array => self::activeLecturerOptions())
                            ->default($record->first_supervisor_id)
                            ->searchable()
                            ->required(),
                        Select::make('second_supervisor_id')
                            ->label(__('academic.final_projects.fields.second_supervisor'))
                            ->options(static fn (): array => self::activeLecturerOptions())
                            ->default($record->second_supervisor_id)
                            ->searchable()
                            ->nullable(),
                        Select::make('first_examiner_id')
                            ->label(__('academic.final_projects.fields.first_examiner'))
                            ->options(static fn (): array => self::activeLecturerOptions())
                            ->default($record->first_examiner_id)
                            ->searchable()
                            ->nullable(),
                        Select::make('second_examiner_id')
                            ->label(__('academic.final_projects.fields.second_examiner'))
                            ->options(static fn (): array => self::activeLecturerOptions())
                            ->default($record->second_examiner_id)
                            ->searchable()
                            ->nullable(),
                    ])
                    ->action(static function (FinalProject $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(FinalProjectService::class)->approveAndPlot(
                                $record,
                                $actor,
                                (int) $data['first_supervisor_id'],
                                filled($data['second_supervisor_id'] ?? null) ? (int) $data['second_supervisor_id'] : null,
                                filled($data['first_examiner_id'] ?? null) ? (int) $data['first_examiner_id'] : null,
                                filled($data['second_examiner_id'] ?? null) ? (int) $data['second_examiner_id'] : null,
                            );

                            Notification::make()
                                ->title(__('academic.notifications.final_project_approved'))
                                ->success()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject_proposal')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.reject_thesis'))
                    ->label(__('academic.actions.reject_thesis'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(static fn (FinalProject $record): bool => $record->status === FinalProjectStatus::Proposed)
                    ->form([
                        Textarea::make('rejection_note')
                            ->label(__('academic.final_projects.fields.rejection_note'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(static function (FinalProject $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(FinalProjectService::class)->rejectProposal(
                                $record,
                                $actor,
                                (string) $data['rejection_note'],
                            );

                            Notification::make()
                                ->title(__('academic.notifications.final_project_rejected'))
                                ->warning()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('record_defense_grade')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.record_defense_grade'))
                    ->label(__('academic.actions.record_defense_grade'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('primary')
                    ->visible(static fn (FinalProject $record): bool => in_array($record->status, [
                        FinalProjectStatus::Approved,
                        FinalProjectStatus::InProgress,
                        FinalProjectStatus::Defended,
                        FinalProjectStatus::Failed,
                    ], true))
                    ->form(static fn (FinalProject $record): array => [
                        DatePicker::make('defense_date')
                            ->label(__('academic.final_projects.fields.defense_date'))
                            ->default($record->defense_date?->toDateString() ?? now()->toDateString())
                            ->required(),
                        TextInput::make('final_score')
                            ->label(__('academic.final_projects.fields.final_score'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default($record->final_score)
                            ->required(),
                    ])
                    ->action(static function (FinalProject $record, array $data): void {
                        try {
                            app(FinalProjectService::class)->recordDefenseGrade(
                                $record,
                                (float) $data['final_score'],
                                (string) $data['defense_date'],
                            );

                            Notification::make()
                                ->title(__('academic.notifications.defense_grade_recorded'))
                                ->success()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinalProjects::route('/'),
            'create' => CreateFinalProject::route('/create'),
            'view' => ViewFinalProject::route('/{record}'),
            'edit' => EditFinalProject::route('/{record}/edit'),
        ];
    }

    /**
     * Build active lecturer dropdown options across all homebases for thesis supervisor/examiner plotting.
     *
     * @return array<int, string>
     */
    private static function activeLecturerOptions(): array
    {
        return Lecturer::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(static fn (Lecturer $lecturer): array => [
                $lecturer->getKey() => $lecturer->display_name,
            ])
            ->all();
    }
}
