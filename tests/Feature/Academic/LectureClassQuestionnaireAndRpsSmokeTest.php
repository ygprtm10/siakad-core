<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\Pages\ViewLectureClassQuestionnaireRecap;
use App\Models\Academic\Course;
use App\Models\Academic\CourseCplMapping;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseRps;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefGradeComponent;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\CourseEvaluationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LectureClassQuestionnaireAndRpsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $period;

    private StudyProgram $program;

    private Course $course;

    private LectureClass $lectureClass;

    private Employee $primaryLecturer;

    private Employee $secondLecturer;

    private LectureClassEnrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        Role::firstOrCreate(['name' => UserRole::SuperAdmin->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create([
            'name' => 'Super Administrator',
            'username' => 'superadmin_q_rps',
            'is_active' => true,
            'locale' => 'id',
        ]);
        $this->admin->assignRole(UserRole::SuperAdmin->value);

        $faculty = Faculty::query()->create([
            'code' => 'FP',
            'name' => 'Fakultas Pertanian',
            'is_active' => true,
        ]);

        $this->program = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => 'AGB',
            'name' => 'Agribisnis',
            'degree_level' => 'S1',
            'head_of_program_name' => 'Dr. Ir. Siti Rahmawati, M.P.',
            'is_active' => true,
        ]);

        $this->period = AcademicPeriod::query()->create([
            'code' => '20261',
            'name' => '2026 Ganjil',
            'academic_year' => '2026/2027',
            'semester_type' => 1,
            'is_active' => true,
        ]);

        $system = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
        ]);

        $meetingType = RefMeetingType::query()->firstOrCreate(
            ['code' => 'K'],
            ['name' => 'Kuliah', 'short_name' => 'K', 'is_exam' => false, 'counts_as_meeting' => true, 'is_system' => true],
        );

        $gradeElement = RefGradeComponent::query()->firstOrCreate(
            ['code' => 'UAS'],
            ['name' => 'UAS'],
        );

        $this->primaryLecturer = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->program->getKey(),
            'nip' => '198001012010011001',
            'full_name' => 'Budi Santoso',
            'front_title' => 'Dr.',
            'back_title' => 'M.Si.',
            'is_active' => true,
        ]);

        $this->secondLecturer = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->program->getKey(),
            'nip' => '198505052012012002',
            'full_name' => 'Dewi Lestari',
            'back_title' => 'M.P.',
            'is_active' => true,
        ]);

        $this->course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->program->getKey(),
            'curriculum_year' => '2026',
            'code' => 'AB1101',
            'name' => 'Ekonomi Makro',
            'theory_credits' => 2,
            'practice_credits' => 0,
            'total_credits' => 2,
            'credits' => 2.00,
            'sks_face_to_face' => 2.00,
            'course_type' => CourseType::Mandatory,
            'coordinator_id' => $this->primaryLecturer->getKey(),
            'default_semester' => 1,
            'is_active' => true,
        ]);

        CourseRps::query()->create([
            'course_id' => $this->course->getKey(),
            'compiled_date' => '2026-08-24',
            'description_id' => '<p>Deskripsi singkat ekonomi makro nasional.</p>',
            'objectives' => '<p>Mahasiswa memahami indikator makroekonomi dan kebijakan fiskal.</p>',
            'learning_materials' => '<p>Pendapatan nasional, inflasi, dan kebijakan moneter.</p>',
            'primary_references' => '<p>Mankiw, N. G. Macroeconomics.</p>',
            'secondary_references' => '<p>Blanchard, O. Macroeconomics.</p>',
            'software_media' => '<p>Microsoft Excel dan LMS.</p>',
            'hardware_media' => '<p>Proyektor dan Laptop.</p>',
        ]);

        $cpl = StudyProgramCpl::query()->create([
            'study_program_id' => $this->program->getKey(),
            'curriculum_year' => '2026',
            'code' => 'CPL-01',
            'description_id' => 'Mampu menganalisis isu makroekonomi agribisnis.',
            'sort_order' => 1,
        ]);

        CourseCplMapping::query()->create([
            'course_id' => $this->course->getKey(),
            'study_program_cpl_id' => $cpl->getKey(),
        ]);

        $cpmk = CourseCpmk::query()->create([
            'course_id' => $this->course->getKey(),
            'code' => 'CPMK-1',
            'description_id' => 'Mahasiswa mampu menghitung PDB dan laju inflasi.',
            'sort_order' => 1,
        ]);

        $plan = CourseLearningPlan::query()->create([
            'course_id' => $this->course->getKey(),
            'session_number' => 1,
            'meeting_type_id' => $meetingType->getKey(),
            'material_id' => '<p>Pengantar Ekonomi Makro</p>',
            'assessment_indicator' => '<p>Ketepatan menjelaskan indikator PDB</p>',
            'assessment_criteria' => '<p>Kuis tertulis</p>',
            'offline_method' => '<p>Ceramah interaktif</p>',
            'online_method' => '<p>Diskusi LMS</p>',
            'assessment_weight' => 10.00,
        ]);
        $plan->cpmks()->attach($cpmk->getKey());

        $this->lectureClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->program->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'name' => '1A',
            'lecture_system_id' => $system->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'teaching_method' => LectureClass::TEACHING_METHOD_TEAM,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'employee_id' => $this->primaryLecturer->getKey(),
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'employee_id' => $this->secondLecturer->getKey(),
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        $this->enrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'student_nim' => '202601001',
            'student_name' => 'Ahmad Fauzi',
            'study_program_id' => $this->program->getKey(),
            'entry_year' => '2026',
        ]);

        LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'grade_element_id' => $gradeElement->getKey(),
            'evaluation_type_code' => CourseEvaluationService::TYPE_COGNITIVE_FINAL,
            'weight' => 100.00,
            'is_passing_requirement' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_rekap_kuesioner_empty_state_returns_200(): void
    {
        $this->actingAs($this->admin);

        $classId = $this->lectureClass->getRouteKey();

        $this->get("/academic/list-kelas/{$classId}/rekap-kuesioner")
            ->assertOk()
            ->assertSee('Rekap Kuesioner')
            ->assertSee('Jumlah Responden : 0 / 1')
            ->assertSee('Pertanyaan kuesioner pada periode ini belum dimasukkan')
            ->assertSee('Open Question');
    }

    public function test_rekap_kuesioner_livewire_filters_and_populated_questions_render_cleanly(): void
    {
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $scaleQuestion1 = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'category' => 'Kompetensi Pedagogik',
            'question_type' => QuestionnaireQuestion::TYPE_SCALE,
            'question_text' => 'Dosen menyampaikan materi secara sistematis dan mudah dipahami.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $scaleQuestion2 = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'category' => 'Kompetensi Profesional',
            'question_type' => QuestionnaireQuestion::TYPE_SCALE,
            'question_text' => 'Dosen menguasai substansi keilmuan mata kuliah dengan baik.',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $openQuestion = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'category' => 'Kompetensi Pedagogik',
            'question_type' => QuestionnaireQuestion::TYPE_OPEN,
            'question_text' => 'Tuliskan saran perbaikan untuk perkuliahan ini.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'employee_id' => $this->primaryLecturer->getKey(),
            'lecture_class_enrollment_id' => $this->enrollment->getKey(),
            'questionnaire_question_id' => $scaleQuestion1->getKey(),
            'score' => 5,
            'submitted_at' => now(),
        ]);

        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'employee_id' => $this->primaryLecturer->getKey(),
            'lecture_class_enrollment_id' => $this->enrollment->getKey(),
            'questionnaire_question_id' => $openQuestion->getKey(),
            'answer_text' => 'Penyampaian sangat jelas dan interaktif.',
            'submitted_at' => now(),
        ]);

        $component = Livewire::test(ViewLectureClassQuestionnaireRecap::class, [
            'record' => $this->lectureClass->getRouteKey(),
        ])
            ->assertOk()
            ->assertSee('Jumlah Responden : 1 / 1')
            ->assertSee($scaleQuestion1->question_text)
            ->assertSee($scaleQuestion2->question_text)
            ->assertSee('5.00')
            ->assertSee($openQuestion->question_text)
            ->assertSee('Penyampaian sangat jelas dan interaktif.');

        // Filter by Jenis Kuesioner = Kompetensi Profesional
        $component->set('filterData.selected_category', 'Kompetensi Profesional')
            ->assertSee($scaleQuestion2->question_text)
            ->assertDontSee($scaleQuestion1->question_text);

        // Switch Dosen Pengajar to second lecturer (0 answers submitted)
        $component->set('filterData.selected_category', null)
            ->set('filterData.selected_employee_id', $this->secondLecturer->getKey())
            ->assertSee('Jumlah Responden : 0 / 1')
            ->assertSee($scaleQuestion1->question_text);
    }

    public function test_rps_subpage_returns_200_and_displays_course_rps_summary(): void
    {
        $this->actingAs($this->admin);

        $classId = $this->lectureClass->getRouteKey();

        $this->get("/academic/list-kelas/{$classId}/rps")
            ->assertOk()
            ->assertSee('Rencana Pembelajaran Semester')
            ->assertSee('Tujuan Instruksional Umum')
            ->assertSee('Bahan Ajar')
            ->assertSee('Dokumen RPS')
            ->assertSee('Mahasiswa memahami indikator makroekonomi dan kebijakan fiskal.')
            ->assertSee('Pendapatan nasional, inflasi, dan kebijakan moneter.');
    }

    public function test_printable_rep_rps_returns_200_and_renders_formal_sections(): void
    {
        $this->actingAs($this->admin);

        $classId = $this->lectureClass->getRouteKey();

        $this->get("/academic/rep-rps/{$classId}")
            ->assertOk()
            ->assertSee('Laporan RPS Mata Kuliah')
            ->assertSee('RENCANA PEMBELAJARAN SEMESTER')
            ->assertSee('OTORISASI')
            ->assertSee('Rencana Pembelajaran')
            ->assertSee('Rencana Evaluasi')
            ->assertSee('CPL-01')
            ->assertSee('CPMK-1')
            ->assertSee('Pengantar Ekonomi Makro')
            ->assertSee('Dr. Ir. Siti Rahmawati, M.P.')
            ->assertSee('UAS');
    }
    public function test_lecturer_rps_displays_session_outcomes_and_weight(): void
    {
        $data = \App\Filament\Academic\LecturerServices::learningPlan($this->course);
        $this->assertEquals(10, $data['weight']);
        $this->assertSame(1, $data['weightedPlans']);
        $this->assertSame('CPMK-1', $data['plans']->first()->cpmks->first()->code);

        $html = view('filament.academic.pages.lecturer-rps', $data + [
            'selected' => $this->lectureClass,
        ])->render();

        $this->assertStringContainsString('CPMK-1', $html);
        $this->assertStringContainsString('10.00%', $html);
        $this->assertStringContainsString('Pengantar Ekonomi Makro', $html);

        $empty = \App\Filament\Academic\LecturerServices::learningPlan(null);
        $this->assertTrue($empty['plans']->isEmpty());
        $this->assertSame(0, $empty['weightedPlans']);
    }
    public function test_assigned_lecturer_can_edit_rps_with_conflict_and_access_protection(): void
    {
        Role::firstOrCreate(['name' => UserRole::Lecturer->value, 'guard_name' => 'web']);
        $developer = User::factory()->create();
        $developer->assignRole(UserRole::Lecturer->value);
        $this->primaryLecturer->update(['user_id' => $developer->id]);
        $this->course->rpsDevelopers()->create(['employee_id' => $this->primaryLecturer->id]);

        $this->actingAs($developer);
        $editor = \Livewire\Livewire::test(\App\Livewire\Academic\LecturerRpsEditor::class, ['courseId' => $this->course->id]);
        $editor->set('form.objectives', 'Tujuan baru')->call('save')->assertHasNoErrors();
        $this->assertSame('Tujuan baru', $this->course->rps()->firstOrFail()->objectives);

        $this->course->rps()->update(['objectives' => 'Perubahan lain']);
        $editor->set('form.objectives', 'Versi lama')->call('save')->assertHasErrors('form');
        $this->assertSame('Perubahan lain', $this->course->rps()->firstOrFail()->objectives);

        $plan = $this->course->learningPlans()->firstOrFail();
        $sessions = \Livewire\Livewire::test(\App\Livewire\Academic\LecturerRpsSessionEditor::class, ['courseId' => $this->course->id])
            ->set('planId', $plan->id)->set('form.assessment_weight', 101)
            ->call('save')->assertHasErrors('form.assessment_weight')
            ->set('cpmkIds', [999999])->set('form.assessment_weight', 15)
            ->call('save')->assertHasErrors('cpmkIds.0')
            ->set('cpmkIds', $plan->cpmks()->pluck('course_cpmks.id')->all())
            ->set('form.material_id', 'Materi revisi')->set('form.assessment_weight', 15)
            ->call('save')->assertHasNoErrors();
        $this->assertSame('Materi revisi', $plan->refresh()->material_id);
        $this->assertEquals(15, $plan->assessment_weight);
        $this->assertCount(1, $plan->cpmks);
        $plan->update(['assessment_weight' => 20]);
        $sessions->set('form.assessment_weight', 30)->call('save')->assertHasErrors('form');
        $this->assertEquals(20, $plan->refresh()->assessment_weight);

        \Livewire\Livewire::test(\App\Livewire\Academic\LecturerRpsSessionEditor::class, ['courseId' => $this->course->id])
            ->call('newPlan')->set('sessionNumber', $plan->session_number)
            ->set('meetingTypeId', $plan->meeting_type_id)->set('form.material_id', 'Materi baru')
            ->call('createPlan')->assertHasErrors('sessionNumber')
            ->set('sessionNumber', $plan->session_number + 1)
            ->set('cpmkIds', $plan->cpmks()->pluck('course_cpmks.id')->all())
            ->call('createPlan')->assertHasNoErrors()->assertSet('creating', false);
        $createdPlan = $this->course->learningPlans()->where('session_number', $plan->session_number + 1)->firstOrFail();
        $this->assertSame('Materi baru', $createdPlan->material_id);
        $this->assertCount(1, $createdPlan->cpmks);

        \Livewire\Livewire::test(\App\Livewire\Academic\LecturerRpsSessionEditor::class, ['courseId' => $this->course->id])
            ->set('planId', $createdPlan->id)->set('sessionNumber', $plan->session_number)
            ->call('save')->assertHasErrors('sessionNumber')
            ->set('sessionNumber', $plan->session_number + 2)->set('meetingTypeId', 999999)
            ->call('save')->assertHasErrors('meetingTypeId')
            ->set('meetingTypeId', $plan->meeting_type_id)->call('save')->assertHasNoErrors();
        $this->assertEquals($plan->session_number + 2, $createdPlan->refresh()->session_number);

        $other = User::factory()->create();
        $other->assignRole(UserRole::Lecturer->value);
        $this->secondLecturer->update(['user_id' => $other->id]);
        $this->actingAs($other);
        \Livewire\Livewire::test(\App\Livewire\Academic\LecturerRpsEditor::class, ['courseId' => $this->course->id])->assertNotFound();
        \Livewire\Livewire::test(\App\Livewire\Academic\LecturerRpsSessionEditor::class, ['courseId' => $this->course->id])->assertNotFound();
    }
}
