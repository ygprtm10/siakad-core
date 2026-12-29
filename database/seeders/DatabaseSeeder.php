<?php

namespace Database\Seeders;

use App\Services\Gate\WorkUnitSyncService;
use Illuminate\Database\Seeder;

/**
 * Root database seeder orchestrating Stage 1 idempotent seeders.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            SpmbReferenceSeeder::class,
            SpmbSelectionReferenceSeeder::class,
            RegionSeeder::class,
            RegionReferenceSeeder::class,
            SpmbEducationReferenceSeeder::class,
            SpmbBiodataReferenceSeeder::class,
            BiodataReferenceSeeder::class,
            StudentReferenceSeeder::class,
            EmployeeReferenceSeeder::class,
            SpmbComplementaryReferenceSeeder::class,
            AdmissionSeeder::class,
            AdmissionPeriodSettingsSeeder::class,
            AdmissionTrackProgramTypeSeeder::class,
            SpmbSelectionOperationSeeder::class,
            SpmbGraduationOperationSeeder::class,
            FinanceSeeder::class,
            FinanceReferenceSeeder::class,
            PaymentReferenceSeeder::class,
            UktGroupSeeder::class,
            AcademicSeeder::class,
            BridgefeederSeeder::class,
            AdminLogSeeder::class,
            SystemSettingSeeder::class,
            UniversityProfileSeeder::class,
            EmployeeSeeder::class,
            EmployeeScheduleSeeder::class,
            StudyProgramSettingSeeder::class,
            ServiceQuestionnaireSeeder::class,
            ReportTemplateSeeder::class,
            AppAndLetterSettingsSeeder::class,
            PortalAnnouncementAndConsultationSeeder::class,
            AcademicActivityAndCalendarSeeder::class,
            PortalBroadcastAndLetterRequestSeeder::class,
            CurriculumYearSeeder::class,
            AcademicYearSeeder::class,
            CourseCatalogSeeder::class,
            StudyProgramCurriculumSeeder::class,
            EvaluationTemplateSeeder::class,
            OutcomeManagementSeeder::class,
            LectureClassSeeder::class,
            StudentSeeder::class,
            LectureClassEnrollmentSeeder::class,
            LectureSessionSeeder::class,
            StudentSemesterStatusSeeder::class,
            StudentRemainingClustersSeeder::class,
            StudentFinalClustersSeeder::class,
            AdminFinalSubmenusSeeder::class,
            ThesisProposalSeeder::class,
            ThesisProposalSubnavSeeder::class,
            ThesisProposalGradesAndRulesSeeder::class,
            ThesisProposalClosureSeeder::class,
            FinalThesisSeeder::class,
            FinalThesisExamAndGradeSeeder::class,
            FinalThesisFinalGradeAndRulesSeeder::class,
            FinalThesisClosureSeeder::class,
            YudisiumEligibilityAndValidationSeeder::class,
            YudisiumDetailAndRequirementsSeeder::class,
            YudisiumPeriodSeeder::class,
            SupportingActivitySeeder::class,
            QuestionnaireAndGraduationPeriodSeeder::class,
            GraduationParticipantsAndShortSemesterSeeder::class,
            ShortSemesterPeriodsSeeder::class,
            StudentActivitySeeder::class,
            ActivityValidationAndViolationsSeeder::class,
            SkpiProgramSettingSeeder::class,
            ViolationValidationAndSkpiSeeder::class,
            KampusBerdampakSeeder::class,
        ]);

        app(WorkUnitSyncService::class)->sync();
    }
}
