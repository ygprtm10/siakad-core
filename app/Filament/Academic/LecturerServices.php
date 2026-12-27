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
}
