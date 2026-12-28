<?php

namespace App\Filament\Academic;

use App\Filament\Academic\Pages\AcademicAdvisoryPage;
use App\Filament\Academic\Pages\BulkAttendanceBapPage;
use App\Filament\Academic\Pages\ClassGridGradingPage;
use App\Filament\Academic\Pages\GradeAssignments;
use App\Filament\Academic\Pages\LecturerConsultations;
use App\Filament\Academic\Pages\ThesisSupervisionPage;

final class LecturerServices
{
    public static function links(): array
    {
        $links = [];
        foreach ([
            'attendance' => [BulkAttendanceBapPage::class, 'clipboard-document-check'],
            'grades' => [ClassGridGradingPage::class, 'chart-bar'],
            'tasks' => [GradeAssignments::class, 'document-check'],
            'advising' => [AcademicAdvisoryPage::class, 'academic-cap'],
            'consult' => [LecturerConsultations::class, 'chat-bubble-left-right'],
            'thesis' => [ThesisSupervisionPage::class, 'book-open'],
        ] as $key => [$page, $icon]) {
            if ($page::canAccess()) {
                $links[$key] = ['url' => $page::getUrl(panel: 'academic'), 'icon' => 'heroicon-o-'.$icon, 'page' => $page];
            }
        }

        return $links;
    }

    public static function learningPlan(?\App\Models\Academic\Course $course): array
    {
        $rps = $course?->rps;
        $plans = $course?->learningPlans ?? collect();
        $prefix = 'academic.curriculum_management.courses.';
        $english = app()->isLocale('en');
        $description = ($english && filled($rps?->description_en)) || blank($rps?->description_id)
            ? 'description_en' : 'description_id';
        $plain = static fn ($value) => trim(html_entity_decode(strip_tags(
            str_ireplace(['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", (string) $value)
        )));

        return compact('rps', 'plans', 'prefix', 'english', 'description', 'plain');
    }
}
