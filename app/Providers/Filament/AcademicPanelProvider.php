<?php

namespace App\Providers\Filament;

use App\Filament\Academic\Pages\CoursePackagePage;
use App\Filament\Academic\Pages\CourseReportPage;
use App\Filament\Academic\Pages\GradeAssignments;
use App\Filament\Academic\Pages\Reports\AcademicCalendarReportPage;
use App\Filament\Academic\Pages\Reports\AdvisingJournalReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorDistributionReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorStudentsReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceFillReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\AttendancePercentageReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceRecapReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceSheetReportPage;
use App\Filament\Academic\Pages\Reports\ClassCapacityReportPage;
use App\Filament\Academic\Pages\Reports\ClassJournalReportPage;
use App\Filament\Academic\Pages\Reports\ClassMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\CollectiveKhsReportPage;
use App\Filament\Academic\Pages\Reports\CoursePeriodGradesReportPage;
use App\Filament\Academic\Pages\Reports\CourseSyllabusReportPage;
use App\Filament\Academic\Pages\Reports\DropoutRiskReportPage;
use App\Filament\Academic\Pages\Reports\EdomRecapReportPage;
use App\Filament\Academic\Pages\Reports\EmployeeListReportPage;
use App\Filament\Academic\Pages\Reports\ExamBlockedStudentsReportPage;
use App\Filament\Academic\Pages\Reports\ExamCardReportPage;
use App\Filament\Academic\Pages\Reports\ExamMinutesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisExamGradesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisExamScheduleReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisListReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisMinutesReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisStudentRecapReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisSupervisionReportPage;
use App\Filament\Academic\Pages\Reports\FinalThesisTotalStudentsReportPage;
use App\Filament\Academic\Pages\Reports\GpaRankingReportPage;
use App\Filament\Academic\Pages\Reports\GpaRecapReportPage;
use App\Filament\Academic\Pages\Reports\GradeConversionReportPage;
use App\Filament\Academic\Pages\Reports\GradeDistributionReportPage;
use App\Filament\Academic\Pages\Reports\GradeLockReportPage;
use App\Filament\Academic\Pages\Reports\GraduationBookReportPage;
use App\Filament\Academic\Pages\Reports\GraduationYudisiumListReportPage;
use App\Filament\Academic\Pages\Reports\KhsReportPage;
use App\Filament\Academic\Pages\Reports\KknGradeReportPage;
use App\Filament\Academic\Pages\Reports\KmGradesByClassReportPage;
use App\Filament\Academic\Pages\Reports\KmGradesByStudentReportPage;
use App\Filament\Academic\Pages\Reports\KmStudentKrsReportPage;
use App\Filament\Academic\Pages\Reports\KrsDistributionReportPage;
use App\Filament\Academic\Pages\Reports\KrsRecapReportPage;
use App\Filament\Academic\Pages\Reports\KrsReportPage;
use App\Filament\Academic\Pages\Reports\KrsStatusReportPage;
use App\Filament\Academic\Pages\Reports\LecturerAttendanceFillReportPage;
use App\Filament\Academic\Pages\Reports\LecturerAttendanceRecapReportPage;
use App\Filament\Academic\Pages\Reports\LecturerBiodataCompletenessReportPage;
use App\Filament\Academic\Pages\Reports\LecturerEdomReportPage;
use App\Filament\Academic\Pages\Reports\LecturerHonorariumReportPage;
use App\Filament\Academic\Pages\Reports\LecturerListReportPage;
use App\Filament\Academic\Pages\Reports\LecturerRatioReportPage;
use App\Filament\Academic\Pages\Reports\LecturerScheduleRecapReportPage;
use App\Filament\Academic\Pages\Reports\LecturerSemesterScheduleReportPage;
use App\Filament\Academic\Pages\Reports\LecturerTeachingSkReportPage;
use App\Filament\Academic\Pages\Reports\LecturerTeachingSksRecapReportPage;
use App\Filament\Academic\Pages\Reports\LectureGradesReportPage;
use App\Filament\Academic\Pages\Reports\ManualReportPage;
use App\Filament\Academic\Pages\Reports\ProposalExamScoresReportPage;
use App\Filament\Academic\Pages\Reports\ProposalRequirementMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnairePerQuestionReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnaireRecapReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnaireReportPage;
use App\Filament\Academic\Pages\Reports\RepeatingCoursesReportPage;
use App\Filament\Academic\Pages\Reports\SemesterScheduleReportPage;
use App\Filament\Academic\Pages\Reports\ServiceQuestionnaireRecapReportPage;
use App\Filament\Academic\Pages\Reports\SkkmReportPage;
use App\Filament\Academic\Pages\Reports\SkpiListReportPage;
use App\Filament\Academic\Pages\Reports\StudentAcademicStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentAchievementRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentBiodataRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentBlocksReportPage;
use App\Filament\Academic\Pages\Reports\StudentCardReportPage;
use App\Filament\Academic\Pages\Reports\StudentCertificateReportPage;
use App\Filament\Academic\Pages\Reports\StudentCountByStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentCurriculumReportPage;
use App\Filament\Academic\Pages\Reports\StudentDiplomaReportPage;
use App\Filament\Academic\Pages\Reports\StudentGpaReportPage;
use App\Filament\Academic\Pages\Reports\StudentGradesReportPage;
use App\Filament\Academic\Pages\Reports\StudentListReportPage;
use App\Filament\Academic\Pages\Reports\StudentProgramRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentSemesterStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\StudyDurationReportPage;
use App\Filament\Academic\Pages\Reports\StudyProgramCurriculumReportPage;
use App\Filament\Academic\Pages\Reports\SupportingActivityReportPage;
use App\Filament\Academic\Pages\Reports\TemporaryTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\ThesisAdvisorRecapReportPage;
use App\Filament\Academic\Pages\Reports\ThesisAdvisorSkReportPage;
use App\Filament\Academic\Pages\Reports\ThesisExaminerSkReportPage;
use App\Filament\Academic\Pages\Reports\ThesisLecturerDistributionReportPage;
use App\Filament\Academic\Pages\Reports\ThesisProposalListReportPage;
use App\Filament\Academic\Pages\Reports\ThesisProposalMinutesReportPage;
use App\Filament\Academic\Pages\Reports\ThesisRequirementMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\TransferStudentsReportPage;
use App\Filament\Academic\Pages\Reports\WeeklyProgramScheduleReportPage;
use App\Filament\Academic\Pages\Reports\YudisiumListReportPage;
use App\Filament\Academic\Pages\RoomMonitoringPage;
use App\Filament\Academic\Pages\RoomUsageRecapPage;
use App\Filament\Academic\Pages\SemesterStatusPage;
use App\Filament\Academic\Pages\StudentActivityValidationPage;
use App\Filament\Academic\Pages\StudentEvaluationPage;
use App\Filament\Academic\Pages\StudentSkpiReportPage;
use App\Filament\Academic\Pages\StudentViolationValidationPage;
use App\Filament\Academic\Pages\UniversityProfilePage;
use App\Filament\Academic\Pages\YudisiumDocumentNumberingPage;
use App\Filament\Academic\Resources\AcademicAdvisors\AcademicAdvisorResource;
use App\Filament\Academic\Resources\AcademicAdvisors\Pages\ListAcademicAdvisors;
use App\Filament\Academic\Resources\AcademicYears\AcademicYearResource;
use App\Filament\Academic\Resources\Buildings\BuildingResource;
use App\Filament\Academic\Resources\CampusLocations\CampusLocationResource;
use App\Filament\Academic\Resources\Classrooms\ClassroomResource;
use App\Filament\Academic\Resources\Courses\CourseResource;
use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use App\Filament\Academic\Resources\Departments\DepartmentResource;
use App\Filament\Academic\Resources\EdomCategories\EdomCategoryResource;
use App\Filament\Academic\Resources\EducationLevels\EducationLevelResource;
use App\Filament\Academic\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Filament\Academic\Resources\ExternalUniversities\ExternalUniversityResource;
use App\Filament\Academic\Resources\Faculties\FacultyResource;
use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Filament\Academic\Resources\FinalThesisGradeElements\FinalThesisGradeElementResource;
use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use App\Filament\Academic\Resources\FinalThesisStages\FinalThesisStageResource;
use App\Filament\Academic\Resources\GraduationParticipants\GraduationParticipantResource;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\ListGraduationParticipants;
use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Filament\Academic\Resources\ShortSemesterConfigs\ShortSemesterConfigResource;
use App\Filament\Academic\Resources\ShortSemesterCourses\ShortSemesterCourseResource;
use App\Filament\Academic\Resources\ShortSemesterParticipants\ShortSemesterParticipantResource;
use App\Filament\Academic\Resources\ShortSemesterPeriods\ShortSemesterPeriodResource;
use App\Filament\Academic\Resources\SkpiProgramSettings\SkpiProgramSettingResource;
use App\Filament\Academic\Resources\ThesisRequirementReferences\ThesisRequirementReferenceResource;
use App\Filament\Academic\Resources\GradeConversions\GradeConversionListResource;
use App\Filament\Academic\Resources\GradeWhitenings\GradeWhiteningResource;
use App\Filament\Academic\Resources\GradeWhitenings\Pages\ListGradeWhitenings;
use App\Filament\Academic\Resources\InstitutionContacts\InstitutionContactResource;
use App\Filament\Academic\Resources\Institutions\InstitutionResource;
use App\Filament\Academic\Resources\LearningSystems\LearningSystemResource;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Filament\Academic\Resources\MandatoryElectiveCourseGroups\MandatoryElectiveCourseGroupResource;
use App\Filament\Academic\Resources\OutcomeManagements\OutcomeManagementResource;
use App\Filament\Academic\Resources\QuestionnaireAnswers\QuestionnaireAnswerResource;
use App\Filament\Academic\Resources\QuestionnaireQuestions\QuestionnaireQuestionResource;
use App\Filament\Academic\Resources\StudentAchievementTypes\StudentAchievementTypeResource;
use App\Filament\Academic\Resources\StudentActivities\StudentActivityResource;
use App\Filament\Academic\Resources\StudentActivityDocumentTypes\StudentActivityDocumentTypeResource;
use App\Filament\Academic\Resources\StudentActivityGroups\StudentActivityGroupResource;
use App\Filament\Academic\Resources\StudentActivityLevels\StudentActivityLevelResource;
use App\Filament\Academic\Resources\StudentActivityRanks\StudentActivityRankResource;
use App\Filament\Academic\Resources\StudentActivityTypes\StudentActivityTypeResource;
use App\Filament\Academic\Resources\StudentExits\StudentExitResource;
use App\Filament\Academic\Resources\StudentHolds\StudentHoldResource;
use App\Filament\Academic\Resources\StudentViolationGroups\StudentViolationGroupResource;
use App\Filament\Academic\Resources\StudentViolations\StudentViolationResource;
use App\Filament\Academic\Resources\StudentViolationSanctions\StudentViolationSanctionResource;
use App\Filament\Academic\Resources\StudentViolationTypes\StudentViolationTypeResource;
use App\Filament\Academic\Resources\StudyConcentrations\StudyConcentrationResource;
use App\Filament\Academic\Resources\StudyLeaveApprovals\StudyLeaveApprovalResource;
use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Filament\Academic\Resources\StudyPrograms\StudyProgramResource;
use App\Filament\Academic\Resources\ThesisProposalGradeCompositions\Pages\ListThesisProposalGradeCompositions;
use App\Filament\Academic\Resources\ThesisProposalGradeCompositions\ThesisProposalGradeCompositionResource;
use App\Filament\Academic\Resources\ThesisProposalGradeElements\ThesisProposalGradeElementResource;
use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use App\Filament\Academic\Resources\ThesisProposalStages\ThesisProposalStageResource;
use App\Filament\Academic\Resources\TransferStudents\TransferStudentResource;
use App\Filament\Academic\Resources\UniversityEducationLevels\UniversityEducationLevelResource;
use App\Filament\Academic\Resources\YudisiumDecrees\YudisiumDecreeResource;
use App\Filament\Academic\Resources\YudisiumEligibilities\YudisiumEligibilityResource;
use App\Filament\Academic\Resources\YudisiumParticipants\YudisiumParticipantResource;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\YudisiumPeriodRequirementResource;
use App\Filament\Academic\Resources\YudisiumRequirements\YudisiumRequirementResource;
use App\Filament\Academic\Resources\YudisiumValidations\YudisiumValidationResource;
use App\Filament\Actions\SwitchModuleAction;
use App\Http\Middleware\AuthenticateToGate;
use App\Services\Gate\AdminImpersonationService;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use App\Filament\Academic\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Unified SIM Akademik (/academic) Filament panel serving Academic Admins, Faculty Admins,
 * Lecturers, and Super Admins with role-based menus and study-program unit scope filtering.
 */
class AcademicPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('academic')
            ->path('academic')
            ->brandName(fn (): string => __('gate.panels.academic'))
            ->colors([
                'primary' => Color::Blue,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                static fn (): View => view('filament.academic.components.sub-navigation-overflow-fix'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                static fn (): View => view('filament.academic.components.dashboard-styles'),
                scopes: Dashboard::class,
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.admin-impersonation-return-action', [
                    'isImpersonating' => app(AdminImpersonationService::class)->isImpersonating(),
                    'leaveUrl' => route('admin.impersonation.leave'),
                ]),
            )
            ->renderHook(
                TablesRenderHook::TOOLBAR_BEFORE,
                static fn (): View => view('filament.academic.components.grade-whitening-info-callout'),
                scopes: ListGradeWhitenings::class,
            )
            ->renderHook(
                TablesRenderHook::TOOLBAR_BEFORE,
                static fn (): View => view('filament.academic.components.thesis-proposal-grade-composition-notice'),
                scopes: ListThesisProposalGradeCompositions::class,
            )
            ->renderHook(
                TablesRenderHook::TOOLBAR_BEFORE,
                static fn (): View => view('filament.academic.components.graduation-participant-ipk-warning'),
                scopes: ListGraduationParticipants::class,
            )
            ->renderHook(
                PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER,
                static fn (): View => view('filament.academic.components.academic-advisor-bottom-notice'),
                scopes: ListAcademicAdvisors::class,
            )
            ->userMenuItems([
                SwitchModuleAction::make(),
            ])
            ->navigationGroups([
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.portal')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.perkuliahan')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.kemahasiswaan')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.kampus_berdampak')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.data_pelengkap')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.laporan')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.setting')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.monitoring')),
            ])
            ->navigationItems([
                NavigationItem::make(static fn (): string => __('academic.curriculum_management.cluster_label'))
                    ->key('academic.perkuliahan.manajemen_kurikulum')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->sort(1)
                    ->visible(static fn (): bool => CourseResource::canViewAny()
                        || StudyProgramCurriculumResource::canViewAny()
                        || EvaluationTemplateResource::canViewAny()
                        || OutcomeManagementResource::canViewAny()
                        || MandatoryElectiveCourseGroupResource::canViewAny()
                        || CurriculumYearResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('academic.class_data.parent_label'))
                    ->key('academic.perkuliahan.data_kelas')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->sort(2)
                    ->visible(static fn (): bool => LectureClassResource::canViewAny()
                        || LectureSessionResource::canViewAny()
                        || GradeWhiteningResource::canViewAny()
                        || AcademicYearResource::canViewAny()
                        || RoomMonitoringPage::canAccess()
                        || RoomUsageRecapPage::canAccess()
                        || GradeAssignments::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.administrasi.parent_label'))
                    ->key('academic.perkuliahan.administrasi')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->sort(3)
                    ->visible(static fn (): bool => SemesterStatusPage::canAccess()
                        || AcademicAdvisorResource::canViewAny()
                        || CoursePackagePage::canAccess()
                        || StudentEvaluationPage::canAccess()
                        || TransferStudentResource::canViewAny()
                        || StudentHoldResource::canViewAny()
                        || StudyLeaveApprovalResource::canViewAny()
                        || GradeConversionListResource::canViewAny()
                        || StudentExitResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('academic.thesis_proposals.parent_label'))
                    ->key('academic.perkuliahan.proposal_tugas_akhir')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->sort(4)
                    ->visible(static fn (): bool => ThesisProposalResource::canViewAny()
                        || ThesisProposalStageResource::canViewAny()
                        || ThesisProposalStageRuleResource::canViewAny()
                        || ThesisProposalGradeElementResource::canViewAny()
                        || ThesisProposalGradeCompositionResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('academic.final_theses.parent_label'))
                    ->key('academic.perkuliahan.data_tugas_akhir')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedBookmarkSquare)
                    ->sort(5)
                    ->visible(static fn (): bool => FinalThesisResource::canViewAny()
                        || FinalThesisStageResource::canViewAny()
                        || FinalThesisStageRuleResource::canViewAny()
                        || FinalThesisGradeElementResource::canViewAny()
                        || ThesisRequirementReferenceResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('yudisium.parent_label'))
                    ->key('academic.perkuliahan.data_yudisium')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedTrophy)
                    ->sort(6)
                    ->visible(static fn (): bool => YudisiumEligibilityResource::canViewAny()
                        || YudisiumValidationResource::canViewAny()
                        || YudisiumDecreeResource::canViewAny()
                        || YudisiumDocumentNumberingPage::canAccess()
                        || YudisiumParticipantResource::canViewAny()
                        || YudisiumRequirementResource::canViewAny()
                        || YudisiumPeriodRequirementResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('questionnaire.parent_label'))
                    ->key('academic.perkuliahan.kuesioner')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->sort(8)
                    ->visible(static fn (): bool => QuestionnaireQuestionResource::canViewAny()
                        || QuestionnaireAnswerResource::canViewAny()
                        || EdomCategoryResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('graduation_period.parent_label'))
                    ->key('academic.perkuliahan.data_wisuda')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->sort(9)
                    ->visible(static fn (): bool => GraduationPeriodResource::canViewAny()
                        || GraduationParticipantResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('short_semester.parent_label'))
                    ->key('academic.perkuliahan.semester_pendek')
                    ->group(static fn (): string => __('academic.nav_groups.perkuliahan'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->sort(10)
                    ->visible(static fn (): bool => ShortSemesterConfigResource::canViewAny()
                        || ShortSemesterPeriodResource::canViewAny()
                        || ShortSemesterCourseResource::canViewAny()
                        || ShortSemesterParticipantResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('student_activity.parent_label'))
                    ->key('academic.kemahasiswaan.aktivitas')
                    ->group(static fn (): string => __('academic.nav_groups.kemahasiswaan'))
                    ->icon(Heroicon::OutlinedTrophy)
                    ->sort(1)
                    ->visible(static fn (): bool => StudentActivityTypeResource::canViewAny()
                        || StudentActivityGroupResource::canViewAny()
                        || StudentActivityResource::canViewAny()
                        || StudentActivityValidationPage::canAccess()
                        || StudentActivityLevelResource::canViewAny()
                        || StudentAchievementTypeResource::canViewAny()
                        || StudentActivityRankResource::canViewAny()
                        || StudentActivityDocumentTypeResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('student_violation.parent_label'))
                    ->key('academic.kemahasiswaan.pelanggaran')
                    ->group(static fn (): string => __('academic.nav_groups.kemahasiswaan'))
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->sort(2)
                    ->visible(static fn (): bool => StudentViolationTypeResource::canViewAny()
                        || StudentViolationGroupResource::canViewAny()
                        || StudentViolationSanctionResource::canViewAny()
                        || StudentViolationResource::canViewAny()
                        || StudentViolationValidationPage::canAccess()),
                NavigationItem::make(static fn (): string => __('skpi.parent_label'))
                    ->key('academic.kemahasiswaan.skpi')
                    ->group(static fn (): string => __('academic.nav_groups.kemahasiswaan'))
                    ->icon(Heroicon::OutlinedDocumentCheck)
                    ->sort(3)
                    ->visible(static fn (): bool => SkpiProgramSettingResource::canViewAny()
                        || StudentSkpiReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('kemahasiswaan_reports.parent_label'))
                    ->key('academic.kemahasiswaan.laporan')
                    ->group(static fn (): string => __('academic.nav_groups.kemahasiswaan'))
                    ->icon(Heroicon::OutlinedDocumentChartBar)
                    ->sort(4)
                    ->visible(static fn (): bool => StudentAchievementRecapReportPage::canAccess()
                        || SkpiListReportPage::canAccess()
                        || SkkmReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('kampus_berdampak.reports.parent_label'))
                    ->key('academic.kampus_berdampak.laporan')
                    ->group(static fn (): string => __('academic.nav_groups.kampus_berdampak'))
                    ->icon(Heroicon::OutlinedDocumentChartBar)
                    ->sort(3)
                    ->visible(static fn (): bool => KmGradesByStudentReportPage::canAccess()
                        || KmGradesByClassReportPage::canAccess()
                        || KmStudentKrsReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.university_profile.nav_parent'))
                    ->key('academic.data_pelengkap.perguruan_tinggi')
                    ->group(static fn (): string => __('academic.nav_groups.data_pelengkap'))
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->sort(1)
                    ->visible(static fn (): bool => UniversityProfilePage::canAccess()
                        || FacultyResource::canViewAny()
                        || StudyProgramResource::canViewAny()
                        || StudyConcentrationResource::canViewAny()
                        || UniversityEducationLevelResource::canViewAny()
                        || LearningSystemResource::canViewAny()
                        || ClassroomResource::canViewAny()
                        || ExternalUniversityResource::canViewAny()
                        || InstitutionResource::canViewAny()
                        || InstitutionContactResource::canViewAny()
                        || EducationLevelResource::canViewAny()
                        || DepartmentResource::canViewAny()
                        || BuildingResource::canViewAny()
                        || CampusLocationResource::canViewAny()),
                NavigationItem::make(static fn (): string => __('academic_reports.parents.manual_reports'))
                    ->key('academic.laporan.laporan_manual')
                    ->group(static fn (): string => __('academic.nav_groups.laporan'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->sort(1)
                    ->visible(static fn (): bool => ManualReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.reports.parents.mahasiswa'))
                    ->key('academic.laporan.mahasiswa')
                    ->group(static fn (): string => __('academic.nav_groups.laporan'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->sort(2)
                    ->visible(static fn (): bool => AttendanceSheetReportPage::canAccess()
                        || KhsReportPage::canAccess()
                        || KrsReportPage::canAccess()
                        || StudentListReportPage::canAccess()
                        || DropoutRiskReportPage::canAccess()
                        || TransferStudentsReportPage::canAccess()
                        || StudentTranscriptReportPage::canAccess()
                        || StudentBlocksReportPage::canAccess()
                        || TemporaryTranscriptReportPage::canAccess()
                        || StudentDiplomaReportPage::canAccess()
                        || KrsStatusReportPage::canAccess()
                        || StudentCardReportPage::canAccess()
                        || AttendanceRecapReportPage::canAccess()
                        || CollectiveKhsReportPage::canAccess()
                        || AttendanceMonitoringReportPage::canAccess()
                        || StudyDurationReportPage::canAccess()
                        || GradeConversionReportPage::canAccess()
                        || StudentCurriculumReportPage::canAccess()
                        || StudentCertificateReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.reports.parents.perkuliahan'))
                    ->key('academic.laporan.perkuliahan')
                    ->group(static fn (): string => __('academic.nav_groups.laporan'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->sort(3)
                    ->visible(static fn (): bool => SemesterScheduleReportPage::canAccess()
                        || AttendancePercentageReportPage::canAccess()
                        || AttendanceFillReportPage::canAccess()
                        || ClassJournalReportPage::canAccess()
                        || RepeatingCoursesReportPage::canAccess()
                        || QuestionnaireReportPage::canAccess()
                        || ExamMinutesReportPage::canAccess()
                        || ExamCardReportPage::canAccess()
                        || StudyProgramCurriculumReportPage::canAccess()
                        || CourseSyllabusReportPage::canAccess()
                        || KrsDistributionReportPage::canAccess()
                        || CourseReportPage::canAccess()
                        || ExamBlockedStudentsReportPage::canAccess()
                        || EdomRecapReportPage::canAccess()
                        || SupportingActivityReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.reports.parents.dosen'))
                    ->key('academic.laporan.dosen')
                    ->group(static fn (): string => __('academic.nav_groups.laporan'))
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->sort(4)
                    ->visible(static fn (): bool => LecturerSemesterScheduleReportPage::canAccess()
                        || LecturerListReportPage::canAccess()
                        || LecturerRatioReportPage::canAccess()
                        || LecturerAttendanceRecapReportPage::canAccess()
                        || LecturerTeachingSkReportPage::canAccess()
                        || LecturerScheduleRecapReportPage::canAccess()
                        || AdvisorDistributionReportPage::canAccess()
                        || AdvisingJournalReportPage::canAccess()
                        || AdvisorStudentsReportPage::canAccess()
                        || LecturerHonorariumReportPage::canAccess()
                        || LecturerBiodataCompletenessReportPage::canAccess()
                        || LecturerAttendanceFillReportPage::canAccess()
                        || LecturerEdomReportPage::canAccess()
                        || LecturerTeachingSksRecapReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.reports.parents.tingkat_akhir'))
                    ->key('academic.laporan.tingkat_akhir')
                    ->group(static fn (): string => __('academic.nav_groups.laporan'))
                    ->icon(Heroicon::OutlinedDocumentCheck)
                    ->sort(5)
                    ->visible(static fn (): bool => ThesisProposalListReportPage::canAccess()
                        || FinalThesisListReportPage::canAccess()
                        || FinalThesisExamScheduleReportPage::canAccess()
                        || FinalThesisTotalStudentsReportPage::canAccess()
                        || FinalThesisSupervisionReportPage::canAccess()
                        || FinalThesisStudentRecapReportPage::canAccess()
                        || FinalThesisExamGradesReportPage::canAccess()
                        || GraduationYudisiumListReportPage::canAccess()
                        || YudisiumListReportPage::canAccess()
                        || ThesisAdvisorRecapReportPage::canAccess()
                        || FinalThesisMinutesReportPage::canAccess()
                        || ThesisProposalMinutesReportPage::canAccess()
                        || GraduationBookReportPage::canAccess()
                        || ThesisLecturerDistributionReportPage::canAccess()
                        || ProposalExamScoresReportPage::canAccess()
                        || ThesisAdvisorSkReportPage::canAccess()
                        || ThesisExaminerSkReportPage::canAccess()
                        || ThesisRequirementMonitoringReportPage::canAccess()
                        || ProposalRequirementMonitoringReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.reports.parents.nilai'))
                    ->key('academic.laporan.nilai')
                    ->group(static fn (): string => __('academic.nav_groups.laporan'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->sort(6)
                    ->visible(static fn (): bool => StudentGpaReportPage::canAccess()
                        || GpaRecapReportPage::canAccess()
                        || GradeDistributionReportPage::canAccess()
                        || KknGradeReportPage::canAccess()
                        || LectureGradesReportPage::canAccess()
                        || StudentGradesReportPage::canAccess()
                        || GpaRankingReportPage::canAccess()
                        || CoursePeriodGradesReportPage::canAccess()
                        || GradeLockReportPage::canAccess()),
                NavigationItem::make(static fn (): string => __('academic.reports.parents.administrasi'))
                    ->key('academic.laporan.administrasi')
                    ->group(static fn (): string => __('academic.nav_groups.laporan'))
                    ->icon(Heroicon::OutlinedFolderOpen)
                    ->sort(7)
                    ->visible(static fn (): bool => QuestionnaireRecapReportPage::canAccess()
                        || KrsRecapReportPage::canAccess()
                        || StudentSemesterStatusReportPage::canAccess()
                        || StudentCountByStatusReportPage::canAccess()
                        || StudentAcademicStatusReportPage::canAccess()
                        || AcademicCalendarReportPage::canAccess()
                        || ClassCapacityReportPage::canAccess()
                        || ClassMonitoringReportPage::canAccess()
                        || EmployeeListReportPage::canAccess()
                        || WeeklyProgramScheduleReportPage::canAccess()
                        || StudentProgramRecapReportPage::canAccess()
                        || QuestionnairePerQuestionReportPage::canAccess()
                        || StudentBiodataRecapReportPage::canAccess()
                        || ServiceQuestionnaireRecapReportPage::canAccess()),
            ])
            ->discoverClusters(in: app_path('Filament/Academic/Clusters'), for: 'App\Filament\Academic\Clusters')
            ->discoverResources(in: app_path('Filament/Academic/Resources'), for: 'App\Filament\Academic\Resources')
            ->discoverPages(in: app_path('Filament/Academic/Pages'), for: 'App\Filament\Academic\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Academic/Widgets'), for: 'App\Filament\Academic\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AuthenticateToGate::class,
            ]);
    }
}
