<?php

namespace App\Filament\Academic;

use App\Filament\Academic\Pages\GradeAssignments;
use App\Filament\Academic\Pages\LecturerConsultations;
use App\Filament\Academic\Resources\AcademicAdvisors\AcademicAdvisorResource;
use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;

final class LecturerServices
{
    public static function links(): array
    {
        $links = [];
        foreach ([
            'attendance' => [LectureClassResource::class, 'clipboard-document-check', 'index'],
            'grades' => [LectureClassResource::class, 'chart-bar', 'index'],
            'tasks' => [GradeAssignments::class, 'document-check', null],
            'advising' => [AcademicAdvisorResource::class, 'academic-cap', 'index'],
            'consult' => [LecturerConsultations::class, 'chat-bubble-left-right', null],
            'thesis' => [FinalThesisResource::class, 'book-open', 'index'],
        ] as $key => [$target, $icon, $resourcePage]) {
            if ($resourcePage !== null) {
                if ($target::canViewAny()) {
                    $links[$key] = ['url' => $target::getUrl($resourcePage, [], panel: 'academic'), 'icon' => 'heroicon-o-'.$icon, 'page' => $target];
                }
            } elseif ($target::canAccess()) {
                $links[$key] = ['url' => $target::getUrl(panel: 'academic'), 'icon' => 'heroicon-o-'.$icon, 'page' => $target];
            }
        }

        return $links;
    }

    public static function learningPlan(?\App\Models\Academic\Course $course): array
    {
        $course?->loadMissing(['learningPlans.cpmks', 'learningPlans.meetingType']);
        $rps = $course?->rps;
        $plans = $course?->learningPlans ?? collect();
        $prefix = 'academic.curriculum_management.courses.';
        $english = app()->isLocale('en');
        $description = ($english && filled($rps?->description_en)) || blank($rps?->description_id)
            ? 'description_en' : 'description_id';
        $plain = static fn ($value) => trim(html_entity_decode(strip_tags(
            str_ireplace(['</p>', '<br>', '<br/>', '<br />', '</li>'], "\n", (string) $value)
        )));

        $weight = $plans->sum(fn ($plan) => (float) $plan->assessment_weight);
        $weightedPlans = $plans->filter(fn ($plan) => $plan->assessment_weight !== null)->count();

        return compact('rps', 'plans', 'prefix', 'english', 'description', 'plain', 'weight', 'weightedPlans');
    }
}
