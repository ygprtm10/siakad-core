<?php

namespace App\Filament\Academic\Pages;

use App\Enums\FinalProjectStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Models\Academic\FinalProject;
use App\Models\Academic\Lecturer;
use App\Models\User;
use App\Services\Academic\FinalProjectService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Lecturer Thesis Supervision Log & Defense Grade page on /academic.
 */
class ThesisSupervisionPage extends Page implements HasTable
{
    use UsesLecturerWorkspace;

    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 13;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.navigation.lecturer_workspace');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.final_projects.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.final_projects.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->hasAnyRole([UserRole::Lecturer->value, UserRole::SuperAdmin->value]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $user = Auth::user();
                $lecturer = $this->getCurrentLecturer();

                $query = FinalProject::query()
                    ->with(['student.studyProgram', 'academicPeriod', 'logs'])
                    ->orderByDesc('id');

                if ($lecturer !== null) {
                    $lecturerId = $lecturer->getKey();
                    $query->where(static function (Builder $sub) use ($lecturerId): void {
                        $sub->where('first_supervisor_id', $lecturerId)
                            ->orWhere('second_supervisor_id', $lecturerId)
                            ->orWhere('first_examiner_id', $lecturerId)
                            ->orWhere('second_examiner_id', $lecturerId);
                    });
                } elseif (! ($user instanceof User && $user->hasRole(UserRole::SuperAdmin->value))) {
                    $query->whereRaw('1 = 0');
                }

                return $query;
            })
            ->columns([
                TextColumn::make('academicPeriod.code')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('academic.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('student.nim')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('admission.applicants.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable(),
                TextColumn::make('title')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('academic.final_projects.fields.title'))
                    ->limit(55)
                    ->wrap(),
                TextColumn::make('role_label')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('academic.final_projects.fields.lecturer_role'))
                    ->badge()
                    ->color('info')
                    ->state(function (FinalProject $record): string {
                        $lecturer = $this->getCurrentLecturer();

                        if ($lecturer === null) {
                            return '-';
                        }

                        if ($record->isSupervisor($lecturer)) {
                            return __('academic.final_projects.roles.supervisor');
                        }

                        return __('academic.final_projects.roles.examiner');
                    }),
                TextColumn::make('logs_count')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('academic.final_projects.fields.supervision_count'))
                    ->state(static fn (FinalProject $record): int => $record->logs->count()),
                TextColumn::make('final_score')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('academic.final_projects.fields.final_score'))
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('grade_letter')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('academic.grades.fields.grade_letter'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->extraCellAttributes(fn (TextColumn $column) => ['data-label' => e($column->getLabel())])
                    ->label(__('academic.final_projects.fields.status'))
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('academic.final_projects.fields.status'))
                    ->options(FinalProjectStatus::class),
            ])
            ->recordActions([
                Action::make('supervision_history')
                    ->label(__('lecturer_home.history'))
                    ->modalHeading(fn (FinalProject $record) => $record->title)
                    ->modalContent(fn (FinalProject $record) => view('filament.academic.pages.lecturer-history', ['logs' => $record->logs]))
                    ->modalSubmitAction(false),
                Action::make('log_supervision')
                    ->button()
                    ->hiddenLabel(fn () => ! $this->usesLecturerPortal())
                    ->size('sm')
                    ->tooltip(__('academic.actions.log_supervision'))
                    ->label(__('academic.actions.log_supervision'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color('info')
                    ->visible(function (FinalProject $record): bool {
                        $lecturer = $this->getCurrentLecturer();

                        return $lecturer !== null
                            && $record->isSupervisor($lecturer)
                            && in_array($record->status, [
                                FinalProjectStatus::Approved,
                                FinalProjectStatus::InProgress,
                                FinalProjectStatus::Defended,
                            ], true);
                    })
                    ->form([
                        DatePicker::make('guidance_date')
                            ->label(__('academic.final_projects.fields.guidance_date'))
                            ->default(now()->toDateString())
                            ->required(),
                        Textarea::make('notes')
                            ->label(__('academic.final_projects.fields.guidance_notes'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (FinalProject $record, array $data): void {
                        $lecturer = $this->getCurrentLecturer();

                        if ($lecturer === null) {
                            return;
                        }

                        try {
                            app(FinalProjectService::class)->recordSupervisionLog(
                                $record,
                                $lecturer,
                                (string) $data['guidance_date'],
                                (string) $data['notes'],
                                true,
                            );

                            Notification::make()
                                ->title(__('academic.notifications.supervision_log_recorded'))
                                ->success()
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
                    ->hiddenLabel(fn () => ! $this->usesLecturerPortal())
                    ->size('sm')
                    ->tooltip(__('academic.actions.record_defense_grade'))
                    ->label(__('academic.actions.record_defense_grade'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('success')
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
                    ->action(function (FinalProject $record, array $data): void {
                        $lecturer = $this->getCurrentLecturer();

                        try {
                            app(FinalProjectService::class)->recordDefenseGrade(
                                $record,
                                (float) $data['final_score'],
                                (string) $data['defense_date'],
                                $lecturer,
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

    /**
     * Resolve the currently authenticated lecturer profile, if linked.
     */
    private function getCurrentLecturer(): ?Lecturer
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Lecturer::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }
}
