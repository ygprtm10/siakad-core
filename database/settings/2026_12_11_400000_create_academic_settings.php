<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Seed default academic policy settings.
     */
    public function up(): void
    {
        $this->migrator->add('academic.require_evaluation_for_grade_report', true);
        $this->migrator->add('academic.min_attendance_percentage', 75.0);
        $this->migrator->add('academic.repeat_course_grade_policy', 'best');
        $this->migrator->add('academic.default_first_semester_max_credits', 20);
        $this->migrator->add('academic.default_grade_weights', [
            'attendance' => 10,
            'assignment' => 20,
            'midterm' => 30,
            'final' => 40,
        ]);
        $this->migrator->add('academic.min_graduation_credits', 144);
        $this->migrator->add('academic.min_graduation_gpa', 2.00);
    }
};
