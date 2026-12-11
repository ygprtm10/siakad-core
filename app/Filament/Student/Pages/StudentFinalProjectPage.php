<?php

namespace App\Filament\Student\Pages;

use App\Enums\FinalProjectStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\FinalProject;
use App\Models\Academic\FinalProjectLog;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\FinalProjectService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal page for compact thesis title submission, supervisor/examiner info, defense result, and guidance logs.
 */
class StudentFinalProjectPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 7;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.final_project.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.final_project.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.student_portal.final_project.summary_section'))
                ->columns(3)
                ->schema([
                    TextEntry::make('thesis_title')
                        ->label(__('academic.final_projects.fields.title'))
                        ->state(fn (): string => $this->getLatestFinalProject()?->title ?? __('academic.student_portal.final_project.not_submitted'))
                        ->columnSpan(2),
                    TextEntry::make('thesis_status')
                        ->label(__('academic.final_projects.fields.status'))
                        ->badge()
                        ->color(fn (): string|array|null => $this->getLatestFinalProject()?->status?->getColor() ?? 'gray')
                        ->state(fn (): string => $this->getLatestFinalProject()?->status?->getLabel() ?? __('academic.student_portal.final_project.not_submitted')),
                    TextEntry::make('first_supervisor')
                        ->label(__('academic.final_projects.fields.first_supervisor'))
                        ->state(fn (): string => $this->getLatestFinalProject()?->firstSupervisor?->display_name ?? '-'),
                    TextEntry::make('second_supervisor')
                        ->label(__('academic.final_projects.fields.second_supervisor'))
                        ->state(fn (): string => $this->getLatestFinalProject()?->secondSupervisor?->display_name ?? '-'),
                    TextEntry::make('examiners')
                        ->label(__('academic.final_projects.fields.examiners'))
                        ->state(function (): string {
                            $project = $this->getLatestFinalProject();
                            $names = array_filter([
                                $project?->firstExaminer?->display_name,
                                $project?->secondExaminer?->display_name,
                            ]);

                            return $names !== [] ? implode(', ', $names) : '-';
                        }),
                    TextEntry::make('defense_date')
                        ->label(__('academic.final_projects.fields.defense_date'))
                        ->state(fn (): string => $this->getLatestFinalProject()?->defense_date?->translatedFormat('d F Y') ?? '-'),
                    TextEntry::make('defense_score')
                        ->label(__('academic.final_projects.fields.final_score'))
                        ->state(function (): string {
                            $project = $this->getLatestFinalProject();

                            if ($project === null || $project->final_score === null) {
                                return '-';
                            }

                            return sprintf('%s (%s)', number_format((float) $project->final_score, 2), $project->grade_letter ?? '-');
                        }),
                    TextEntry::make('rejection_note')
                        ->label(__('academic.final_projects.fields.rejection_note'))
                        ->visible(fn (): bool => filled($this->getLatestFinalProject()?->rejection_note))
                        ->color('danger')
                        ->state(fn (): string => (string) ($this->getLatestFinalProject()?->rejection_note ?? ''))
                        ->columnSpanFull(),
                ]),
            Section::make(__('academic.final_projects.relations.logs'))
                ->schema([
                    EmbeddedTable::make(),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit_proposal')
                ->label(__('academic.actions.submit_thesis_proposal'))
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->color('primary')
                ->visible(function (): bool {
                    $project = $this->getLatestFinalProject();

                    return $project === null || in_array($project->status, [
                        FinalProjectStatus::Rejected,
                        FinalProjectStatus::Failed,
                    ], true);
                })
                ->form([
                    TextInput::make('title')
                        ->label(__('academic.final_projects.fields.title'))
                        ->required()
                        ->maxLength(500),
                    Textarea::make('abstract')
                        ->label(__('academic.final_projects.fields.abstract'))
                        ->rows(4),
                ])
                ->action(function (array $data): void {
                    $student = $this->getCurrentStudent();
                    $period = AcademicPeriod::query()->active()->first()
                        ?? AcademicPeriod::query()->orderByDesc('code')->first();

                    if ($student === null || $period === null) {
                        return;
                    }

                    try {
                        app(FinalProjectService::class)->submitProposal(
                            $student,
                            $period,
                            (string) $data['title'],
                            filled($data['abstract'] ?? null) ? (string) $data['abstract'] : null,
                        );

                        Notification::make()
                            ->title(__('academic.notifications.final_project_submitted'))
                            ->success()
                            ->send();
                    } catch (AcademicException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $project = $this->getLatestFinalProject();

                return FinalProjectLog::query()
                    ->with('lecturer')
                    ->where('final_project_id', $project?->getKey() ?? 0)
                    ->orderByDesc('guidance_date');
            })
            ->columns([
                TextColumn::make('guidance_date')
                    ->label(__('academic.final_projects.fields.guidance_date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('lecturer.full_name')
                    ->label(__('academic.lecturers.label')),
                TextColumn::make('notes')
                    ->label(__('academic.final_projects.fields.guidance_notes'))
                    ->wrap(),
                IconColumn::make('is_verified')
                    ->label(__('academic.final_projects.fields.is_verified'))
                    ->boolean(),
            ]);
    }

    /**
     * Resolve the currently authenticated student record.
     */
    private function getCurrentStudent(): ?Student
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Student::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Retrieve the student's latest thesis / final project record with supervisors and examiners loaded.
     */
    private function getLatestFinalProject(): ?FinalProject
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return null;
        }

        return FinalProject::query()
            ->with(['firstSupervisor', 'secondSupervisor', 'firstExaminer', 'secondExaminer'])
            ->where('student_id', $student->getKey())
            ->latest('id')
            ->first();
    }
}
