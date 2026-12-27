<?php

namespace App\Filament\Student\Pages;

use Filament\Livewire\Concerns\HasUserMenu;
use Filament\Support\Components\Attributes\Unexposed;
use Livewire\Attributes\Computed;

trait HasStudentNavigation
{
    use HasUserMenu;

    #[Unexposed]
    public function getLayout(): string
    {
        return 'filament.student.home-layout';
    }

    #[Computed]
    public function shortcuts(): array
    {
        $links = [];
        foreach ([
            'schedule' => [StudentScheduleAttendancePage::class, 'calendar-days'],
            'forum' => [StudentForum::class, 'chat-bubble-left-right'],
            'tasks' => [StudentAssignments::class, 'clipboard-document-check'],
            'krs' => [StudentStudyPlanPage::class, 'document-plus'],
            'khs' => [StudentGradeReportPage::class, 'chart-bar'],
            'billing' => [StudentBillingPage::class, 'wallet'],
            'advisor' => [StudentConsultations::class, 'chat-bubble-left-right'],
            'transcript' => [StudentTranscriptPage::class, 'academic-cap'],
            'evaluation' => [StudentCourseEvaluationPage::class, 'star'],
            'project' => [StudentFinalProjectPage::class, 'book-open'],
            'graduation' => [StudentGraduationPage::class, 'check-badge'],
        ] as $key => [$page, $icon]) {
            if ($page::canAccess()) {
                $links[$key] = ['url' => $page::getUrl(panel: 'student'), 'icon' => 'heroicon-o-'.$icon];
            }
        }

        return $links;
    }
}
