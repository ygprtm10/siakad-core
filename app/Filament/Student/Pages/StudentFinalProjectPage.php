<?php

namespace App\Filament\Student\Pages;

use App\Enums\FinalProjectStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\FinalProject;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\FinalProjectService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal page for compact thesis title submission, supervisor/examiner info, defense result, and guidance logs.
 */
class StudentFinalProjectPage extends Page
{
    use HasStudentNavigation;

    protected string $view = 'filament.student.pages.student-final-project';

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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit_proposal')
                ->label(__('academic.actions.submit_thesis_proposal'))
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->color('primary')
                ->visible(function (): bool {
                    if (! $this->getCurrentStudent()) {
                        return false;
                    }

                    $project = $this->project;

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

                        unset($this->project);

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
    #[\Livewire\Attributes\Computed]
    public function project(): ?FinalProject
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return null;
        }

        return FinalProject::query()
            ->with(['firstSupervisor', 'secondSupervisor', 'firstExaminer', 'secondExaminer', 'logs.lecturer'])
            ->where('student_id', $student->getKey())
            ->latest('id')
            ->first();
    }
}
