<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassGrades;
use App\Models\Academic\Course;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefGradeComponent;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LectureClassGradesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $period;

    private LectureClass $lectureClass;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        Role::firstOrCreate(['name' => UserRole::SuperAdmin->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create([
            'name' => 'Super Administrator',
            'username' => 'superadmin_smoke',
            'is_active' => true,
            'locale' => 'id',
        ]);
        $this->admin->assignRole(UserRole::SuperAdmin->value);

        $faculty = Faculty::query()->create([
            'code' => 'FT',
            'name' => 'Fakultas Teknik',
            'is_active' => true,
        ]);

        $program = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => 'IF',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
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

        RefGradeComponent::query()->firstOrCreate(['code' => 'TGS'], ['name' => 'TUGAS INDIVIDU']);
        RefGradeComponent::query()->firstOrCreate(['code' => 'UTS'], ['name' => 'UTS']);
        RefGradeComponent::query()->firstOrCreate(['code' => 'UAS'], ['name' => 'UAS']);
        RefGradeComponent::query()->firstOrCreate(['code' => 'KHD'], ['name' => 'KEHADIRAN']);

        $course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $program->getKey(),
            'curriculum_year' => '2026',
            'code' => 'IF101',
            'name' => 'Algoritma dan Pemrograman',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => CourseType::Mandatory,
            'is_active' => true,
        ]);

        $this->lectureClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'study_program_id' => $program->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $course->getKey(),
            'name' => '1A',
            'lecture_system_id' => $system->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'is_grade_locked' => false,
            'is_grade_published' => false,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'student_nim' => '202601001',
            'student_name' => 'Ahmad Fauzi',
            'study_program_id' => $program->getKey(),
            'entry_year' => '2026',
            'attendance_pct' => 93.75,
            'final_score' => 85.60,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
        ]);
    }

    public function test_grades_page_renders_in_unlocked_and_locked_states_and_subpages_return_200(): void
    {
        $this->actingAs($this->admin);

        $classId = $this->lectureClass->getRouteKey();

        $this->get("/academic/list-kelas/{$classId}/nilai-perkuliahan")
            ->assertOk();

        $this->lectureClass->update(['is_grade_locked' => true]);

        $this->get("/academic/list-kelas/{$classId}/nilai-perkuliahan")
            ->assertOk();

        $this->get("/academic/list-kelas/{$classId}/nilai-perkuliahan/riwayat")
            ->assertOk();

        $this->get("/academic/list-kelas/{$classId}/nilai-perkuliahan/komposisi")
            ->assertOk();

        $this->get("/academic/list-kelas/{$classId}/nilai-perkuliahan/komposisi/histori")
            ->assertOk();
    }

    public function test_grades_livewire_actions_execute_without_hydrate_hook_collision(): void
    {
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $component = Livewire::test(ManageLectureClassGrades::class, [
            'record' => $this->lectureClass->getRouteKey(),
        ])
            ->assertOk();

        // Trigger Panduan Penilaian modal
        $component->mountAction('gradingGuide')
            ->assertActionMounted('gradingGuide')
            ->unmountAction();

        // Enter and cancel inline edit mode while unlocked
        $component->callAction('startEditing')
            ->assertSet('isEditing', true)
            ->callAction('cancelEditing')
            ->assertSet('isEditing', false);

        // Lock grades (Kunci Nilai)
        $component->callAction('toggleGradeLock');
        $this->assertTrue($this->lectureClass->fresh()->is_grade_locked);

        // Unlock grades (Buka Kunci Nilai)
        $component->callAction('toggleGradeLock');
        $this->assertFalse($this->lectureClass->fresh()->is_grade_locked);

        // Publish grades (Umumkan Nilai) & hide grades (Sembunyikan Nilai)
        $component->callAction('publishGrades');
        $this->assertTrue($this->lectureClass->fresh()->is_grade_published);

        $component->callAction('hideGrades');
        $this->assertFalse($this->lectureClass->fresh()->is_grade_published);
    }

    public function test_printable_grade_reports_and_excel_template_return_200(): void
    {
        $this->actingAs($this->admin);

        $classId = $this->lectureClass->getRouteKey();
        $periodId = $this->period->getKey();

        $this->get("/academic/rep-nilaikuliah?period_id={$periodId}&class_id={$classId}&use_kop=1&format=html")
            ->assertOk()
            ->assertSee('LAPORAN NILAI PERKULIAHAN MAHASISWA')
            ->assertSee('202601001');

        $this->get("/academic/rep-nilaimhs?period_id={$periodId}&class_id={$classId}&use_kop=1&format=html")
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR NILAI MAHASISWA')
            ->assertSee('Ahmad Fauzi');

        $this->get("/academic/list-kelas/{$classId}/template-nilai")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Verify standalone attendance report routes also resolve with panel: 'academic'
        $this->get("/academic/rep-isiabsensidosen/{$classId}")->assertOk();
        $this->get("/academic/rep-rekapabsendosen/{$classId}")->assertOk();
        $this->get("/academic/rep-isiabsensi/{$classId}")->assertOk();
        $this->get("/academic/rep-prosentaseabs/{$classId}")->assertOk();
    }
}
