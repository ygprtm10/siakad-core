<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;

/**
 * Facade service preserving backward compatibility for single-course Laporan RPS Mata Kuliah (rep-rps)
 * by delegating payload construction to CourseRpsPrintDataService.
 */
class CourseRpsPrintService
{
    public function __construct(
        private readonly CourseRpsPrintDataService $courseRpsPrintDataService,
    ) {}

    /**
     * Build the complete structured ViewModel for resources/views/reports/academic/course-rps.blade.php.
     *
     * @return array<string, mixed>
     */
    public function buildPrintViewModel(Course $course): array
    {
        return $this->courseRpsPrintDataService->buildForCourse($course);
    }
}
