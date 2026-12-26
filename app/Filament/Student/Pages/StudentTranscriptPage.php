<?php

namespace App\Filament\Student\Pages;

use App\Enums\RepeatCourseGradePolicy;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Academic Transcript page displaying deduplicated course grades, total earned SKS, and IPK.
 */
class StudentTranscriptPage extends Page
{
    use HasStudentNavigation;

    protected string $view = 'filament.student.pages.student-transcript';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.transcript.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.transcript.title');
    }

    #[\Livewire\Attributes\Computed]
    public function transcript(): array
    {
        $summary = $this->getTranscriptSummary();
        $policy = (string) $summary['policy'];
        $summary['policy_label'] = RepeatCourseGradePolicy::tryFrom($policy)?->getLabel() ?? $policy;
        $summary['pdf_url'] = auth()->user()->student
            ? route('documents.transcript.pdf', ['student' => auth()->user()->student->id]) : null;

        return $summary;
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
     * Compute cumulative transcript metrics using GradeCalculationService.
     *
     * @return array<string, mixed>
     */
    private function getTranscriptSummary(): array
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return [
                'cumulative_gpa' => 0.00,
                'total_credits' => 0,
                'earned_credits' => 0,
                'total_quality_points' => 0.00,
                'policy' => RepeatCourseGradePolicy::Best->value,
                'transcript_items' => collect(),
            ];
        }

        return app(GradeCalculationService::class)->calculateCumulativeGpa($student);
    }
}
