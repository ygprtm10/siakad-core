<?php

namespace App\Filament\Student\Pages;

use App\Enums\GraduationStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\Graduation;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\GraduationEligibilityService;
use App\Services\Academic\GraduationFinalizationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Judicium (Yudisium) page displaying automatic graduation clearance checklist and SK/PISN status.
 */
class StudentGraduationPage extends Page
{
    use HasStudentNavigation;

    protected string $view = 'filament.student.pages.student-graduation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 8;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.graduation.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.graduation.title');
    }

    #[\Livewire\Attributes\Computed]
    public function checklist(): array
    {
        $result = $this->getEligibility();
        $rows = [
            'credits' => [
                'met' => $result['credits_met'],
                'value' => sprintf('%d / %d SKS', $result['earned_credits'], $result['min_graduation_credits']),
                'link' => 'transcript',
            ],
            'gpa' => [
                'met' => $result['gpa_met'],
                'value' => sprintf('%.2f / %.2f', $result['cumulative_gpa'], $result['min_graduation_gpa']),
                'link' => 'khs',
            ],
            'thesis' => [
                'met' => $result['thesis_passed'],
                'value' => __('academic.graduations.checklist.'.($result['thesis_passed'] ? 'passed' : 'incomplete')),
                'link' => 'project',
            ],
            'finance' => [
                'met' => $result['finance_cleared'],
                'value' => __('academic.graduations.checklist.'.($result['finance_cleared'] ? 'cleared' : 'blocked')),
                'link' => 'billing',
            ],
            'library' => [
                'met' => $result['library_cleared'],
                'value' => __('academic.graduations.checklist.'.($result['library_cleared'] ? 'cleared' : 'pending')),
                'link' => null,
            ],
        ];

        return [
            'rows' => $rows,
            'done' => count(array_filter(array_column($rows, 'met'))),
            'missing' => $result['missing_requirements'],
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('apply_judicium')
                ->label(__('academic.actions.apply_judicium'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $graduation = $this->graduation;

                    return $this->getCurrentStudent() !== null
                        && ($graduation === null || $graduation->status === GraduationStatus::Rejected);
                })
                ->action(function (): void {
                    $student = $this->getCurrentStudent();
                    $period = AcademicPeriod::query()->active()->first()
                        ?? AcademicPeriod::query()->orderByDesc('code')->first();

                    if ($student === null || $period === null) {
                        return;
                    }

                    try {
                        app(GraduationFinalizationService::class)->applyForJudicium($student, $period);
                        unset($this->graduation, $this->checklist);

                        Notification::make()
                            ->title(__('academic.notifications.graduation_applied'))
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
     * Retrieve the student's Judicium / graduation record, if any.
     */
    #[\Livewire\Attributes\Computed]
    public function graduation(): ?Graduation
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return null;
        }

        return Graduation::query()
            ->with('academicPeriod')
            ->where('student_id', $student->getKey())
            ->first();
    }

    /**
     * Evaluate the student's live Judicium eligibility checklist.
     *
     * @return array<string, mixed>
     */
    private function getEligibility(): array
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return [
                'eligible' => false,
                'earned_credits' => 0,
                'min_graduation_credits' => 144,
                'credits_met' => false,
                'cumulative_gpa' => 0.00,
                'min_graduation_gpa' => 2.00,
                'gpa_met' => false,
                'thesis_passed' => false,
                'finance_cleared' => false,
                'library_cleared' => false,
                'missing_requirements' => [],
            ];
        }

        return app(GraduationEligibilityService::class)->evaluate($student, $this->graduation);
    }
}
