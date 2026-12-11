<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Reportable and reference entity types synchronized with Neo Feeder PDDikti.
 */
enum FeederEntityType: string implements HasLabel
{
    case StudentBiodata = 'student_biodata';
    case StudentRegistration = 'student_registration';
    case Curriculum = 'curriculum';
    case Course = 'course';
    case CurriculumCourse = 'curriculum_course';
    case CourseClass = 'course_class';
    case ClassLecturer = 'class_lecturer';
    case StudyPlanItem = 'study_plan_item';
    case CourseGrade = 'course_grade';
    case StudentActivity = 'student_activity';
    case Graduation = 'graduation';

    case Region = 'region';
    case Religion = 'religion';
    case RegistrationType = 'registration_type';
    case StudyProgram = 'study_program';
    case AcademicPeriod = 'academic_period';
    case StudentMatch = 'student_match';
    case LecturerMatch = 'lecturer_match';
    case SemesterCycle = 'semester_cycle';

    /**
     * Get the localized label for this entity type.
     */
    public function getLabel(): string
    {
        return __('feeder.entities.'.$this->value);
    }

    /**
     * Return pushable academic entities in strict Neo Feeder dependency order (Stages 1-8).
     *
     * @return list<self>
     */
    public static function pushOrder(): array
    {
        return [
            self::StudentBiodata,
            self::StudentRegistration,
            self::Curriculum,
            self::Course,
            self::CurriculumCourse,
            self::CourseClass,
            self::ClassLecturer,
            self::StudyPlanItem,
            self::CourseGrade,
            self::StudentActivity,
            self::Graduation,
        ];
    }

    /**
     * Return key-value options for Filament filters and selectors.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
