<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Stores institutional academic policies for grading, attendance eligibility, repeat courses, and EDOM gating.
 */
class AcademicSettings extends Settings
{
    public bool $require_evaluation_for_grade_report;

    public float $min_attendance_percentage;

    public string $repeat_course_grade_policy;

    public int $default_first_semester_max_credits;

    public array $default_grade_weights;

    public int $min_graduation_credits;

    public float $min_graduation_gpa;

    /**
     * Get the settings group identifier.
     */
    public static function group(): string
    {
        return 'academic';
    }
}
