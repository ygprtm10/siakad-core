<?php

namespace Tests\Feature\Academic;

use App\Enums\SemesterType;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Dashboard;
use App\Filament\Academic\Widgets\Dashboard\AcademicActionItemsWidget;
use App\Filament\Academic\Widgets\Dashboard\AcademicStatsOverviewWidget;
use App\Filament\Academic\Widgets\Dashboard\AcademicStudentStatisticsWidget;
use App\Filament\Academic\Widgets\Dashboard\AkmByCohortChartWidget;
use App\Filament\Academic\Widgets\Dashboard\AkmByCohortTableWidget;
use App\Filament\Academic\Widgets\Dashboard\AkmByUnitChartWidget;
use App\Filament\Academic\Widgets\Dashboard\AkmByUnitTableWidget;
use App\Filament\Academic\Widgets\Dashboard\GraduatesChartWidget;
use App\Filament\Academic\Widgets\Dashboard\GraduatesTableWidget;
use App\Filament\Academic\Widgets\Dashboard\NewStudentsChartWidget;
use App\Filament\Academic\Widgets\Dashboard\NewStudentsTableWidget;
use App\Filament\Academic\Widgets\Dashboard\QuestionnaireRecapTableWidget;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\AcademicDashboardService;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik Beranda (/academic) rebuild:
 * 1. GET /academic returns 200 with all required filter, KPI, action-item, and 5-tab labels.
 * 2. Berita and promo carousel (Karirlink, Tracer Study) are strictly absent; zero duplicate widgets outside tabs.
 * 3. AcademicDashboardService math verified on synthetic records (KPIs, AKM Cohort, AKM Unit, New Students,
 *    Questionnaire search + X dari Y, Graduates non-zero IPK min/avg/max & study years).
 * 4. Livewire switching across all 5 Statistik Mahasiswa tabs + streamed Excel export for all 5 tabs.
 * 5. Zero RouteNotFoundException on Tanggungan Status Akademik & Set Status Semester deep-links.
 */
class AcademicDashboardSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $prevYearOddPeriod;

    private AcademicPeriod $prevPeriod;

    private AcademicPeriod $activePeriod;

    private Faculty $facultyTech;

    private Faculty $facultyEcon;

    private StudyProgram $prodiInformatics;

    private StudyProgram $prodiInformationSystems;

    private StudyProgram $prodiAccounting;

    private RefLearningSystem $regularSystem;

    private RefLearningSystem $eveningSystem;

    private RefEducationLevel $levelS1;

    private RefEducationLevel $levelS2;

    private AdmissionTrack $trackRegular;

    private AdmissionTrack $trackAchievement;

    private AdmissionWave $wave1;

    private AdmissionWave $wave2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleAndPermissionSeeder::class]);

        $this->admin = User::factory()->create([
            'name' => 'Dashboard Smoke Tester',
            'username' => 'test_academic_dashboard_admin',
            'email' => 'test_dashboard_admin@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admin->assignRole(UserRole::SuperAdmin->value);

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->seedSyntheticFixtures();
    }

    private function seedSyntheticFixtures(): void
    {
        $this->levelS1 = RefEducationLevel::query()->create([
            'code' => 'S1',
            'name' => 'Sarjana',
            'sort_order' => 1,
            'is_higher_education' => true,
        ]);

        $this->levelS2 = RefEducationLevel::query()->create([
            'code' => 'S2',
            'name' => 'Magister',
            'sort_order' => 2,
            'is_higher_education' => true,
        ]);

        $this->regularSystem = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
            'is_active' => true,
        ]);

        $this->eveningSystem = RefLearningSystem::query()->create([
            'code' => 'KRY',
            'name' => 'Karyawan',
            'is_active' => true,
        ]);

        $regPdb = RegistrationType::query()->create([
            'feeder_code' => '1',
            'name' => 'Peserta Didik Baru',
            'is_active' => true,
        ]);

        $regRpl = RegistrationType::query()->create([
            'feeder_code' => '13',
            'name' => 'Rekognisi Pembelajaran Lampau (RPL)',
            'is_active' => true,
        ]);

        $regTransfer = RegistrationType::query()->create([
            'feeder_code' => '2',
            'name' => 'Pindahan',
            'is_active' => true,
        ]);

        $this->prevYearOddPeriod = AcademicPeriod::query()->create([
            'code' => '20251',
            'name' => '2025 Ganjil',
            'short_name' => '20251',
            'academic_year' => '2025/2026',
            'semester_type' => SemesterType::Odd,
            'start_date' => '2025-09-01',
            'end_date' => '2026-01-31',
            'is_active' => false,
        ]);

        $this->prevPeriod = AcademicPeriod::query()->create([
            'code' => '20252',
            'name' => '2025 Genap',
            'short_name' => '20252',
            'academic_year' => '2025/2026',
            'semester_type' => SemesterType::Even,
            'start_date' => '2026-02-01',
            'end_date' => '2026-07-31',
            'is_active' => false,
        ]);

        $this->activePeriod = AcademicPeriod::query()->create([
            'code' => '20261',
            'name' => '2026 Ganjil',
            'short_name' => '20261',
            'academic_year' => '2026/2027',
            'semester_type' => SemesterType::Odd,
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $this->wave1 = AdmissionWave::query()->create([
            'academic_period_id' => $this->activePeriod->id,
            'code' => 'GEL1-2026',
            'name' => 'Gelombang 1',
            'wave_number' => 1,
            'start_date' => '2026-01-01',
            'end_date' => '2026-04-30',
            'is_active' => true,
        ]);

        $this->wave2 = AdmissionWave::query()->create([
            'academic_period_id' => $this->activePeriod->id,
            'code' => 'GEL2-2026',
            'name' => 'Gelombang 2',
            'wave_number' => 2,
            'start_date' => '2026-05-01',
            'end_date' => '2026-08-31',
            'is_active' => true,
        ]);

        $this->trackRegular = AdmissionTrack::query()->create([
            'code' => 'JLR-REG',
            'name' => 'Jalur Reguler',
            'type' => 'regular',
            'registration_type_id' => $regPdb->id,
            'is_active' => true,
        ]);

        $this->trackAchievement = AdmissionTrack::query()->create([
            'code' => 'JLR-PRESTASI',
            'name' => 'Jalur Prestasi',
            'type' => 'regular',
            'registration_type_id' => $regPdb->id,
            'is_active' => true,
        ]);

        $this->facultyTech = Faculty::query()->create([
            'code' => 'FTI',
            'name' => 'Fakultas Teknologi Informasi',
            'short_name' => 'FTI',
            'is_active' => true,
        ]);

        $this->facultyEcon = Faculty::query()->create([
            'code' => 'FEB',
            'name' => 'Fakultas Ekonomi Bisnis',
            'short_name' => 'FEB',
            'is_active' => true,
        ]);

        $this->prodiInformatics = StudyProgram::query()->create([
            'faculty_id' => $this->facultyTech->id,
            'code' => 'IF',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $this->prodiInformationSystems = StudyProgram::query()->create([
            'faculty_id' => $this->facultyTech->id,
            'code' => 'SI',
            'name' => 'Sistem Informasi',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $this->prodiAccounting = StudyProgram::query()->create([
            'faculty_id' => $this->facultyEcon->id,
            'code' => 'AK',
            'name' => 'Akuntansi',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $currIf = Curriculum::query()->create([
            'study_program_id' => $this->prodiInformatics->id,
            'academic_period_id' => $this->activePeriod->id,
            'code' => 'KUR-IF-2026',
            'name' => 'Kurikulum IF 2026',
            'is_active' => true,
        ]);

        $currSi = Curriculum::query()->create([
            'study_program_id' => $this->prodiInformationSystems->id,
            'academic_period_id' => $this->activePeriod->id,
            'code' => 'KUR-SI-2026',
            'name' => 'Kurikulum SI 2026',
            'is_active' => true,
        ]);

        $currAk = Curriculum::query()->create([
            'study_program_id' => $this->prodiAccounting->id,
            'academic_period_id' => $this->activePeriod->id,
            'code' => 'KUR-AK-2026',
            'name' => 'Kurikulum AK 2026',
            'is_active' => true,
        ]);

        // Synthetic students (zero real PII)
        $stu1 = $this->createSyntheticStudent('2026001', 'Mahasiswa Sintetis Satu', $this->prodiInformatics, $currIf, $this->activePeriod, 2026, 'L', $regPdb->id, '2026-09-01', 0.0, $this->trackRegular->id, $this->wave1->id, $this->regularSystem->id);
        $stu2 = $this->createSyntheticStudent('2026002', 'Mahasiswa Sintetis Dua', $this->prodiInformatics, $currIf, $this->activePeriod, 2026, 'P', $regRpl->id, '2026-09-01', 0.0, $this->trackAchievement->id, $this->wave2->id, $this->eveningSystem->id);
        $stu3 = $this->createSyntheticStudent('2026003', 'Mahasiswa Sintetis Tiga', $this->prodiAccounting, $currAk, $this->activePeriod, 2026, 'P', $regTransfer->id, '2026-09-01', 0.0, $this->trackAchievement->id, $this->wave2->id, $this->eveningSystem->id);
        $stu4 = $this->createSyntheticStudent('2025001', 'Mahasiswa Sintetis Empat', $this->prodiInformationSystems, $currSi, $this->prevYearOddPeriod, 2025, 'L', $regPdb->id, '2025-09-01', 0.0, $this->trackRegular->id, $this->wave1->id, $this->regularSystem->id);
        $stu5 = $this->createSyntheticStudent('2018001', 'Mahasiswa Sintetis Lama', $this->prodiInformatics, $currIf, $this->prevYearOddPeriod, 2018, 'L', $regPdb->id, '2018-09-01', 0.0, $this->trackRegular->id, $this->wave1->id, $this->regularSystem->id);
        $stu6 = $this->createSyntheticStudent('2022001', 'Mahasiswa Lulusan Satu', $this->prodiInformatics, $currIf, $this->prevYearOddPeriod, 2022, 'P', $regPdb->id, '2022-09-01', 3.40, $this->trackRegular->id, $this->wave1->id, $this->regularSystem->id);
        $stu7 = $this->createSyntheticStudent('2021001', 'Mahasiswa Lulusan Dua', $this->prodiInformatics, $currIf, $this->prevYearOddPeriod, 2021, 'L', $regPdb->id, '2021-09-01', 3.80, $this->trackAchievement->id, $this->wave2->id, $this->regularSystem->id);

        // Previous period AKM (2025 Genap) for comparison deltas
        StudentSemesterStatus::query()->create([
            'student_id' => $stu4->id,
            'ref_academic_period_id' => $this->prevPeriod->id,
            'semester_number' => 2,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'semester_credits' => 20,
            'ips' => 3.20,
            'ipk' => 3.20,
        ]);

        // Active period AKM (2026 Ganjil):
        // stu1 -> Active (A), stu2 -> Leave (C, mismatched), stu3 -> Active (A, pending KRS),
        // stu4 -> Kampus Merdeka (KM), stu5 -> no AKM (Tanpa AKM)
        StudentSemesterStatus::query()->create([
            'student_id' => $stu1->id,
            'ref_academic_period_id' => $this->activePeriod->id,
            'semester_number' => 1,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'is_krs_submitted' => true,
            'is_krs_approved' => true,
            'semester_credits' => 20,
            'ips' => 3.50,
            'ipk' => 3.50,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $stu2->id,
            'ref_academic_period_id' => $this->activePeriod->id,
            'semester_number' => 1,
            'status' => StudentSemesterStatus::STATUS_LEAVE,
            'status_code' => StudentStatusCode::Leave,
            'semester_credits' => 12,
            'ips' => 0.00,
            'ipk' => 3.10,
            'is_akm_mismatched' => true,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $stu3->id,
            'ref_academic_period_id' => $this->activePeriod->id,
            'semester_number' => 1,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_PENDING,
            'is_krs_submitted' => true,
            'is_krs_approved' => false,
            'semester_credits' => 18,
            'ips' => 3.70,
            'ipk' => 3.70,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $stu4->id,
            'ref_academic_period_id' => $this->activePeriod->id,
            'semester_number' => 3,
            'status' => StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS,
            'status_code' => StudentStatusCode::KampusMerdeka,
            'semester_credits' => 20,
            'ips' => 3.60,
            'ipk' => 3.45,
        ]);

        // Graduates in active period (strictly in prodiInformatics; prodiInformationSystems & prodiAccounting have 0 graduates)
        $yudisiumPeriod = YudisiumPeriod::query()->create([
            'code' => 'YUD-20261',
            'name' => 'Yudisium 2026 Ganjil',
            'ref_academic_period_id' => $this->activePeriod->id,
            'registration_start_date' => '2026-08-01',
            'registration_end_date' => '2026-08-31',
            'yudisium_date' => '2026-09-01',
            'is_active' => true,
        ]);

        YudisiumApplication::query()->create([
            'student_id' => $stu6->id,
            'yudisium_period_id' => $yudisiumPeriod->id,
            'verification_status' => YudisiumApplication::STATUS_APPROVED,
            'is_participant' => true,
            'graduation_date' => '2026-09-01', // 4.0 years from 2022-09-01
        ]);

        YudisiumApplication::query()->create([
            'student_id' => $stu7->id,
            'yudisium_period_id' => $yudisiumPeriod->id,
            'verification_status' => YudisiumApplication::STATUS_APPROVED,
            'is_participant' => true,
            'graduation_date' => '2026-09-01', // 5.0 years from 2021-09-01
        ]);

        // Synthetic teaching lecturers, classes, enrollments & questionnaire answers
        $course1 = Course::query()->create([
            'study_program_id' => $this->prodiInformatics->id,
            'curriculum_year' => '2026',
            'code' => 'IF101',
            'name' => 'Algoritma Sintetis',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'is_active' => true,
        ]);

        $course2 = Course::query()->create([
            'study_program_id' => $this->prodiAccounting->id,
            'curriculum_year' => '2026',
            'code' => 'AK101',
            'name' => 'Akuntansi Sintetis',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'is_active' => true,
        ]);

        $lecturerA = Employee::query()->create([
            'homebase_program_id' => $this->prodiInformatics->id,
            'nip' => '990011001',
            'nidn' => '0099010101',
            'full_name' => 'Dosen Uji Alpha',
            'is_active' => true,
        ]);

        $lecturerB = Employee::query()->create([
            'homebase_program_id' => $this->prodiAccounting->id,
            'nip' => '990011002',
            'nidn' => '0099010102',
            'full_name' => 'Dosen Uji Beta',
            'is_active' => true,
        ]);

        $classA = LectureClass::query()->create([
            'ref_academic_period_id' => $this->activePeriod->id,
            'study_program_id' => $this->prodiInformatics->id,
            'curriculum_year' => '2026',
            'course_id' => $course1->id,
            'name' => 'A',
            'lecture_system_id' => $this->regularSystem->id,
            'capacity' => 40,
            'enrolled_count' => 2,
            'is_grade_locked' => false,
        ]);

        $classB = LectureClass::query()->create([
            'ref_academic_period_id' => $this->activePeriod->id,
            'study_program_id' => $this->prodiAccounting->id,
            'curriculum_year' => '2026',
            'course_id' => $course2->id,
            'name' => 'B',
            'lecture_system_id' => $this->regularSystem->id,
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => true,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $classA->id,
            'employee_id' => $lecturerA->id,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $classB->id,
            'employee_id' => $lecturerB->id,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $enr1 = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $classA->id,
            'student_id' => $stu1->id,
            'student_nim' => $stu1->nim,
            'student_name' => $stu1->full_name,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $classA->id,
            'student_id' => $stu2->id,
            'student_nim' => $stu2->nim,
            'student_name' => $stu2->full_name,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $classB->id,
            'student_id' => $stu3->id,
            'student_nim' => $stu3->nim,
            'student_name' => $stu3->full_name,
        ]);

        $question = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $this->activePeriod->id,
            'number' => 1,
            'question_text' => 'Kejelasan penyampaian materi sintetis',
            'question_type' => QuestionnaireQuestion::TYPE_SCALE,
            'is_essay' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $classA->id,
            'employee_id' => $lecturerA->id,
            'lecture_class_enrollment_id' => $enr1->id,
            'questionnaire_question_id' => $question->id,
            'score' => 5,
            'submitted_at' => now(),
        ]);
    }

    private function createSyntheticStudent(
        string $nim,
        string $fullName,
        StudyProgram $program,
        Curriculum $curriculum,
        AcademicPeriod $entryPeriod,
        int $cohortYear,
        string $gender,
        int $registrationTypeId,
        string $entryDate,
        float $gpa = 0.0,
        ?int $admissionTrackId = null,
        ?int $admissionWaveId = null,
        ?int $studySystemId = null,
    ): Student {
        $user = User::factory()->create([
            'name' => $fullName,
            'username' => 'stu_'.$nim,
            'email' => 'stu_'.$nim.'@siakad.test',
            'is_active' => true,
        ]);

        return Student::query()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $entryPeriod->id,
            'entry_period_code' => $entryPeriod->code,
            'cohort_year' => $cohortYear,
            'nim' => $nim,
            'full_name' => $fullName,
            'gender' => $gender,
            'registration_type_id' => $registrationTypeId,
            'admission_track_id' => $admissionTrackId,
            'admission_wave_id' => $admissionWaveId,
            'lecture_system_id' => $studySystemId ?? $this->regularSystem->id,
            'entry_date' => $entryDate,
            'gpa' => $gpa,
            'status' => 'active',
            'status_code' => StudentStatusCode::Active,
        ]);
    }

    public function test_academic_beranda_renders_all_native_sections_without_berita_or_carousel_or_duplicate_widgets(): void
    {
        $response = $this->get('/academic');

        $response->assertOk()
            ->assertSee('Beranda')
            ->assertSee('beranda-filter-bar')
            ->assertSee('beranda-filter-grid')
            ->assertSee('Periode Akademik')
            ->assertSee('Unit / Program Studi')
            ->assertSee('Filter Lainnya')
            ->assertSee('Mahasiswa Aktif')
            ->assertSee('Rerata IPS Mahasiswa')
            ->assertSee('Mahasiswa Baru')
            ->assertSee('Mahasiswa Lulus')
            ->assertSee('Tanggungan Status Akademik')
            ->assertSee('beranda-action-row')
            ->assertSee('beranda-action-icon')
            ->assertSee('beranda-action-trailing')
            ->assertSee('beranda-action-chevron')
            ->assertSee('beranda-action-toggle')
            ->assertSee('Lihat 2 tanggungan lainnya')
            ->assertSee('Statistik Mahasiswa Periode : 2026 Ganjil')
            ->assertSee('AKM Angkatan')
            ->assertSee('AKM Unit/Prodi')
            ->assertSee('Mahasiswa Baru')
            ->assertSee('Kuesioner')
            ->assertSee('Lulusan')
            ->assertDontSee('Karirlink')
            ->assertDontSee('Tracer Study');

        // Confirm Berita / AnnouncementFeed and promo carousel are absent from Dashboard content
        // (sidebar legitimately contains unrelated Laporan items like "Berita Acara TA").
        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertDontSee('Berita')
            ->assertDontSee('Karirlink')
            ->assertDontSee('Tracer Study');

        // Confirm zero duplicate widgets rendered outside the tab container
        $dashboard = app(Dashboard::class);
        $this->assertSame([
            AcademicStatsOverviewWidget::class,
            AcademicActionItemsWidget::class,
            AcademicStudentStatisticsWidget::class,
        ], $dashboard->getWidgets());

        foreach ([
            AcademicStatsOverviewWidget::class,
            AcademicActionItemsWidget::class,
            AcademicStudentStatisticsWidget::class,
            AkmByCohortChartWidget::class,
            AkmByCohortTableWidget::class,
            AkmByUnitChartWidget::class,
            AkmByUnitTableWidget::class,
            NewStudentsChartWidget::class,
            NewStudentsTableWidget::class,
            QuestionnaireRecapTableWidget::class,
            GraduatesChartWidget::class,
            GraduatesTableWidget::class,
        ] as $widgetClass) {
            $this->assertFalse(
                $widgetClass::isDiscovered(),
                sprintf('Widget [%s] must have $isDiscovered = false to avoid duplicate stacking.', $widgetClass),
            );
        }
    }

    public function test_dashboard_service_computes_accurate_metrics_and_valid_academic_panel_links(): void
    {
        $service = app(AcademicDashboardService::class);
        $filters = [
            'academic_period_id' => $this->activePeriod->id,
            'unit_key' => $service->resolveDefaultFilters()['unit_key'],
        ];

        // 1. KPI Summary
        $kpi = $service->getKpiSummary($filters);
        $this->assertSame(2, $kpi['active_students']['value']);
        $this->assertSame(1, $kpi['active_students']['previous_value']);
        $this->assertSame(100.0, $kpi['active_students']['diff_pct']);
        $this->assertSame('up', $kpi['active_students']['direction']);
        // IPS positive values in 20261: 3.50, 3.70, 3.60 -> avg 3.60 vs prev 3.20 -> +0.40
        $this->assertSame(3.6, $kpi['avg_ips']['value']);
        $this->assertSame('3,60', $kpi['avg_ips']['formatted_value']);
        $this->assertSame(0.4, $kpi['avg_ips']['diff_abs']);
        // New students in 20261: stu1, stu2, stu3 = 3 vs 20251 = 4
        $this->assertSame(3, $kpi['new_students']['value']);
        $this->assertSame(4, $kpi['new_students']['previous_value']);
        // Graduates in 20261: stu6, stu7 = 2 vs 20251 = 0 (no division-by-zero!)
        $this->assertSame(2, $kpi['graduates']['value']);
        $this->assertSame(0, $kpi['graduates']['previous_value']);
        $this->assertSame(100.0, $kpi['graduates']['diff_pct']);

        // Division-by-zero guard on empty period
        $emptyPeriod = AcademicPeriod::query()->create([
            'code' => '20201',
            'name' => '2020 Ganjil',
            'academic_year' => '2020/2021',
            'semester_type' => SemesterType::Odd,
            'is_active' => false,
        ]);
        $emptyKpi = $service->getKpiSummary(['academic_period_id' => $emptyPeriod->id]);
        $this->assertSame(0, $emptyKpi['active_students']['value']);
        $this->assertSame(0.0, $emptyKpi['avg_ips']['value']);

        // 2. Action items & zero RouteNotFoundException (all links inside /academic)
        $actionItems = $service->getAcademicActionItems($filters);
        $this->assertCount(5, $actionItems);
        foreach ($actionItems as $item) {
            $this->assertStringContainsString('/academic', $item['url']);
            $this->assertStringNotContainsString('/admin', $item['url']);
        }
        $byKey = collect($actionItems)->keyBy('key');
        $this->assertSame(3, $byKey->get('missing_akm')['count']); // stu5, stu6, stu7 have no 20261 AKM
        $this->assertSame(2, $byKey->get('unscheduled_classes')['count']); // classA & classB have no schedules
        $this->assertSame(1, $byKey->get('unlocked_classes')['count']); // classA unlocked
        $this->assertSame(1, $byKey->get('unvalidated_krs')['count']); // stu3 pending KRS

        // 3. AKM by Cohort (2018 grouped into <2019 in chart, all rows present in table, totals match row sums)
        $cohortData = $service->getAkmByCohortData($filters);
        $this->assertContains('<2019', $cohortData['chart_labels']);
        $rowTotalSum = array_sum(array_column($cohortData['rows'], 'total'));
        $this->assertSame($rowTotalSum, $cohortData['totals']['total']);
        $this->assertSame(2, $cohortData['totals']['aktif']);
        $this->assertSame(1, $cohortData['totals']['cuti']);
        $this->assertSame(1, $cohortData['totals']['kampus_merdeka']);
        $this->assertSame(3, $cohortData['totals']['tanpa_akm']);
        $this->assertSame(1, $cohortData['totals']['akm_mismatch']);

        // 4. AKM by Unit (bottom-up rollup: University = FTI + FEB)
        $unitData = $service->getAkmByUnitData($filters);
        $uniRow = collect($unitData['rows'])->firstWhere('level', 0);
        $ftiRow = collect($unitData['rows'])->firstWhere('key', 'faculty:'.$this->facultyTech->id);
        $febRow = collect($unitData['rows'])->firstWhere('key', 'faculty:'.$this->facultyEcon->id);
        $this->assertNotNull($uniRow);
        $this->assertNotNull($ftiRow);
        $this->assertNotNull($febRow);
        $this->assertSame($ftiRow['total'] + $febRow['total'], $uniRow['total']);
        $this->assertSame($uniRow['total'], $unitData['totals']['total']);
        $this->assertSame('', $unitData['totals']['avg_sks']);
        $this->assertSame('', $unitData['totals']['avg_ips']);
        $this->assertSame('', $unitData['totals']['avg_ipk']);

        // 5. New Students (PDB=1, RPL=1, Lainnya=1; L=1, P=2)
        $newData = $service->getNewStudentsData($filters);
        $this->assertSame(3, $newData['totals']['total']);
        $this->assertSame(1, $newData['totals']['pdb']);
        $this->assertSame(1, $newData['totals']['rpl']);
        $this->assertSame(1, $newData['totals']['other']);
        $this->assertSame(1, $newData['totals']['male']);
        $this->assertSame(2, $newData['totals']['female']);

        // 6. Questionnaire rows: sorting, "X dari Y" format, and search filter
        $qRows = $service->getQuestionnaireLecturerRows($filters);
        $this->assertCount(2, $qRows);
        $this->assertSame('0099010101', $qRows[0]['nip_nidn']);
        $this->assertSame('1 dari 2', $qRows[0]['respondent_label']);
        $this->assertSame('5.00', $qRows[0]['score_label']);
        $this->assertSame('0 dari 1', $qRows[1]['respondent_label']);
        $this->assertSame('-', $qRows[1]['score_label']);

        $qFiltered = $service->getQuestionnaireLecturerRows($filters, 'Beta');
        $this->assertCount(1, $qFiltered);
        $this->assertSame('0099010102', $qFiltered[0]['nip_nidn']);

        // 7. Graduates: non-zero aggregate NOT skewed by 0-graduate study programs!
        // Only prodiInformatics has 2 graduates: GPA 3.40 (4.0 yrs) and 3.80 (5.0 yrs)
        // True min=3.40, avg=3.60, max=3.80, avg_study_years=4.5 at Prodi, FTI, AND University!
        $gradData = $service->getGraduatesData($filters);
        $gradUni = collect($gradData['rows'])->firstWhere('level', 0);
        $gradFti = collect($gradData['rows'])->firstWhere('key', 'faculty:'.$this->facultyTech->id);
        $gradSi = collect($gradData['rows'])->firstWhere('key', 'program:'.$this->prodiInformationSystems->id);
        $this->assertSame(2, $gradUni['graduate_count']);
        $this->assertSame('3,40', $gradUni['gpa_min']);
        $this->assertSame('3,60', $gradUni['gpa_avg']);
        $this->assertSame('3,80', $gradUni['gpa_max']);
        $this->assertSame('4,5', $gradUni['avg_study_years']);
        $this->assertSame('3,60', $gradFti['gpa_avg']);
        $this->assertSame(0, $gradSi['graduate_count']);
        $this->assertSame('-', $gradSi['gpa_avg']);
        $this->assertSame(2, $gradData['totals']['graduate_count']);
        $this->assertSame('', $gradData['totals']['gpa_avg']);
    }

    public function test_livewire_tab_switching_set_status_link_and_excel_exports_work_for_all_5_tabs(): void
    {
        $service = app(AcademicDashboardService::class);
        $filters = [
            'academic_period_id' => $this->activePeriod->id,
            'unit_key' => $service->resolveDefaultFilters()['unit_key'],
        ];

        $component = Livewire::test(AcademicStudentStatisticsWidget::class, [
            'pageFilters' => $filters,
        ]);

        // Tab 1: AKM Angkatan
        $component->assertOk()
            ->assertSee('AKM per Angkatan')
            ->assertSee('AKM Tidak Sesuai')
            ->assertSee('TOTAL')
            ->assertSee('Download Excel');

        // Tab 2: AKM Unit/Prodi (includes Set Status Semester deep-link inside /academic)
        $component->call('setActiveTab', AcademicDashboardService::TAB_AKM_UNIT)
            ->assertOk()
            ->assertSee('AKM per Fakultas')
            ->assertSee('Status Semester')
            ->assertSee('Rata-rata')
            ->assertSee('Set Status Semester')
            ->assertSee('/academic/set-semester')
            ->assertSee('Total');

        // Tab 3: Mahasiswa Baru
        $component->call('setActiveTab', AcademicDashboardService::TAB_NEW_STUDENTS)
            ->assertOk()
            ->assertSee('Pendaftaran')
            ->assertSee('Jenis Kelamin')
            ->assertSee('PDB')
            ->assertSee('RPL')
            ->assertSee('Total');

        // Tab 4: Kuesioner
        $component->call('setActiveTab', AcademicDashboardService::TAB_QUESTIONNAIRE)
            ->assertOk()
            ->assertSee('NIDN / NIP')
            ->assertSee('Responden')
            ->assertSee('Penilaian')
            ->assertSee('Dosen Uji Alpha')
            ->assertSee('1 dari 2');

        // Tab 5: Lulusan
        $component->call('setActiveTab', AcademicDashboardService::TAB_GRADUATES)
            ->assertOk()
            ->assertSee('Jumlah Lulusan')
            ->assertSee('Rata-rata Masa Studi (Tahun)')
            ->assertSee('3,60')
            ->assertSee('Total');

        // Excel exports stream 200 for all 5 tabs
        foreach ([
            AcademicDashboardService::TAB_AKM_COHORT,
            AcademicDashboardService::TAB_AKM_UNIT,
            AcademicDashboardService::TAB_NEW_STUDENTS,
            AcademicDashboardService::TAB_QUESTIONNAIRE,
            AcademicDashboardService::TAB_GRADUATES,
        ] as $tab) {
            $exportResponse = $service->exportTab($tab, $filters);
            $this->assertInstanceOf(StreamedResponse::class, $exportResponse);
            $this->assertSame(200, $exportResponse->getStatusCode());
        }
    }

    public function test_filter_lanjutan_modal_chart_thickness_and_table_footer_column_counts(): void
    {
        $service = app(AcademicDashboardService::class);
        $baseFilters = [
            'academic_period_id' => $this->activePeriod->id,
            'unit_key' => $service->resolveDefaultFilters()['unit_key'],
        ];

        // 1. Filter Lanjutan modal defines exact 4 fields (Jenjang Pendidikan, Jalur Pendaftaran, Gelombang, Sistem Kuliah) + Batal & Terapkan
        $dashboardInstance = app(Dashboard::class);
        $moreFiltersAction = $dashboardInstance->moreFiltersAction();
        $this->assertSame('Filter Lanjutan', (string) $moreFiltersAction->getModalHeading());
        $this->assertSame('Batal', (string) $moreFiltersAction->getModalCancelAction()->getLabel());
        $this->assertSame('warning', $moreFiltersAction->getModalCancelAction()->getColor());
        $this->assertSame('Terapkan', (string) $moreFiltersAction->getModalSubmitAction()->getLabel());
        $this->assertSame('success', $moreFiltersAction->getModalSubmitAction()->getColor());

        $dashboardTest = Livewire::test(Dashboard::class)
            ->mountAction('moreFilters')
            ->assertActionMounted('moreFilters')
            ->assertSchemaComponentExists('education_level_id', 'mountedActionSchema0')
            ->assertSchemaComponentExists('admission_path', 'mountedActionSchema0')
            ->assertSchemaComponentExists('admission_wave', 'mountedActionSchema0')
            ->assertSchemaComponentExists('study_system', 'mountedActionSchema0')
            ->setActionData([
                'education_level_id' => $this->levelS1->id,
                'admission_path' => $this->trackRegular->id,
                'admission_wave' => $this->wave1->id,
                'study_system' => $this->regularSystem->id,
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSee('Filter Lainnya (4)');

        $this->assertSame($this->levelS1->id, $dashboardTest->get('filters.education_level_id'));
        $this->assertSame($this->trackRegular->id, $dashboardTest->get('filters.admission_path'));
        $this->assertSame($this->wave1->id, $dashboardTest->get('filters.admission_wave'));
        $this->assertSame($this->regularSystem->id, $dashboardTest->get('filters.study_system'));

        // 2. Filtering by each of the 4 fields narrows KPIs & tables accurately
        // education_level_id = S2 (0 programs -> 0 active students)
        $s2Kpi = $service->getKpiSummary($baseFilters + ['education_level_id' => $this->levelS2->id]);
        $this->assertSame(0, $s2Kpi['active_students']['value']);
        $this->assertSame(0, $s2Kpi['new_students']['value']);

        // admission_path = Jalur Reguler (only stu1 active in 20261, 1 new student in 20261)
        $pathKpi = $service->getKpiSummary($baseFilters + ['admission_path' => $this->trackRegular->id]);
        $this->assertSame(1, $pathKpi['active_students']['value']);
        $this->assertSame(1, $pathKpi['new_students']['value']);
        $this->assertSame(1, $pathKpi['graduates']['value']);

        // admission_wave = Gelombang 2 (only stu3 active in 20261, stu2 & stu3 new = 2, stu7 graduate = 1)
        $waveKpi = $service->getKpiSummary($baseFilters + ['admission_wave' => $this->wave2->id]);
        $this->assertSame(1, $waveKpi['active_students']['value']);
        $this->assertSame(2, $waveKpi['new_students']['value']);
        $this->assertSame(1, $waveKpi['graduates']['value']);

        // study_system = Karyawan (stu2 leave, stu3 active -> 1 active, 2 new)
        $sysKpi = $service->getKpiSummary($baseFilters + ['study_system' => $this->eveningSystem->id]);
        $this->assertSame(1, $sysKpi['active_students']['value']);
        $this->assertSame(2, $sysKpi['new_students']['value']);

        // 3. ChartWidget options & datasets enforce barThickness / maxBarThickness
        $chartWidget = app(AkmByCohortChartWidget::class);
        $chartWidget->filters = $baseFilters;
        $chartData = $chartWidget->getData();
        $this->assertNotEmpty($chartData['datasets']);
        foreach ($chartData['datasets'] as $dataset) {
            $this->assertSame(28, $dataset['barThickness']);
            $this->assertSame(32, $dataset['maxBarThickness']);
        }
        $refOptions = new \ReflectionMethod($chartWidget, 'getOptions');
        $options = $refOptions->invoke($chartWidget);
        $this->assertSame(28, $options['datasets']['bar']['barThickness'] ?? null);
        $this->assertSame(32, $options['datasets']['bar']['maxBarThickness'] ?? null);

        // 4. Table footers render exact <tfoot><tr><td> cell counts matching visible leaf columns (10, 12, 7, 6)
        $tableExpectations = [
            AkmByCohortTableWidget::class => 10,
            AkmByUnitTableWidget::class => 12,
            NewStudentsTableWidget::class => 7,
            GraduatesTableWidget::class => 6,
        ];

        foreach ($tableExpectations as $widgetClass => $expectedTdCount) {
            $html = Livewire::test($widgetClass, ['filters' => $baseFilters])->html();
            $this->assertMatchesRegularExpression('/<tfoot>\s*<tr>(.*?)<\/tr>\s*<\/tfoot>/s', $html);
            preg_match('/<tfoot>\s*<tr>(.*?)<\/tr>\s*<\/tfoot>/s', $html, $match);
            $tdCount = preg_match_all('/<td\b[^>]*class="[^"]*beranda-ta-footer-cell[^"]*"/', $match[1] ?? '');
            $this->assertSame(
                $expectedTdCount,
                $tdCount,
                sprintf('Footer <td> count mismatch on [%s].', $widgetClass),
            );
        }
    }
}
