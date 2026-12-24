<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\RoomMonitoringPage;
use App\Filament\Academic\Pages\RoomUsageRecapPage;
use App\Filament\Academic\Resources\AcademicYears\Pages\ListAcademicYears;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassExam;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefAcademicYear;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DataKelasFinalSubmenusSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $period;

    private AcademicPeriod $olderPeriod;

    private StudyProgram $program;

    private Course $course;

    private Employee $lecturer;

    private RefClassroom $roomA;

    private RefClassroom $roomB;

    private LectureClass $lectureClass;

    private LectureClassSession $todaySession;

    private LectureClassExam $todayExam;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        Role::firstOrCreate(['name' => UserRole::SuperAdmin->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create([
            'name' => 'Super Administrator',
            'username' => 'superadmin_data_kelas_final',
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
            'is_active' => true,
        ]);

        $this->period = AcademicPeriod::query()->create([
            'code' => '20261',
            'name' => '2026 Ganjil',
            'academic_year' => '2026/2027',
            'semester_type' => 1,
            'is_active' => true,
        ]);

        $this->olderPeriod = AcademicPeriod::query()->create([
            'code' => '20252',
            'name' => '2025 Genap',
            'academic_year' => '2025/2026',
            'semester_type' => 2,
            'is_active' => false,
        ]);

        $system = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
        ]);

        $meetingType = RefMeetingType::query()->firstOrCreate(
            ['code' => 'K'],
            [
                'name' => 'Kuliah',
                'short_name' => 'K',
                'is_exam' => false,
                'counts_as_meeting' => true,
                'is_system' => true,
            ],
        );

        $this->lecturer = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->program->getKey(),
            'nip' => '198001012010011001',
            'full_name' => 'Budi Santoso',
            'front_title' => 'Dr.',
            'back_title' => 'M.Si.',
            'is_active' => true,
        ]);

        $this->roomA = RefClassroom::query()->create([
            'code' => 'R101',
            'name' => 'Ruang Kuliah 101',
            'capacity' => 50,
            'is_active' => true,
        ]);

        $this->roomB = RefClassroom::query()->create([
            'code' => 'R202',
            'name' => 'Ruang Seminar 202',
            'capacity' => 30,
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
            'is_active' => true,
        ]);

        $this->lectureClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->program->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'name' => '1A',
            'lecture_system_id' => $system->getKey(),
            'capacity' => 45,
            'enrolled_count' => 30,
            'meeting_count' => 16,
        ]);

        $today = Carbon::now((string) config('app.timezone', 'Asia/Jakarta'))->toDateString();

        $this->todaySession = LectureClassSession::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'session_number' => 1,
            'session_date' => $today,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'group_number' => 1,
            'meeting_type_id' => $meetingType->getKey(),
            'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
            'room_id' => $this->roomA->getKey(),
            'status' => LectureClassSession::STATUS_SCHEDULED,
        ]);

        LectureClassSessionLecturer::query()->create([
            'lecture_class_session_id' => $this->todaySession->getKey(),
            'employee_id' => $this->lecturer->getKey(),
            'is_substitute' => false,
        ]);

        $this->todayExam = LectureClassExam::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'exam_type' => LectureClassExam::TYPE_UTS,
            'group_number' => 1,
            'exam_date' => $today,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'room_id' => $this->roomB->getKey(),
        ]);
        $this->todayExam->supervisors()->sync([$this->lecturer->getKey() => ['sort_order' => 1]]);

        // Seed weekly schedules: Room A Monday 2h + Monday 2h = 4h, Room A Wednesday 2h, Unassigned Friday 2h
        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'meeting_type_id' => $meetingType->getKey(),
            'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
            'room_id' => $this->roomA->getKey(),
            'sort_order' => 1,
        ]);

        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'day_of_week' => 1,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'meeting_type_id' => $meetingType->getKey(),
            'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
            'room_id' => $this->roomA->getKey(),
            'sort_order' => 2,
        ]);

        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'day_of_week' => 3,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'meeting_type_id' => $meetingType->getKey(),
            'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
            'room_id' => $this->roomA->getKey(),
            'sort_order' => 3,
        ]);

        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'day_of_week' => 5,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'meeting_type_id' => $meetingType->getKey(),
            'learning_method' => LectureClass::LEARNING_METHOD_ONLINE,
            'room_id' => null,
            'sort_order' => 4,
        ]);
    }

    public function test_tahun_ajaran_page_returns_200_and_supports_create_edit_and_guarded_delete(): void
    {
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $referencedYear = RefAcademicYear::query()->create([
            'year' => '2026',
            'name' => '2026/2027',
        ]);

        $this->get('/academic/ms-tahunajaran')
            ->assertOk()
            ->assertSee('Tahun Ajaran')
            ->assertSee('2026')
            ->assertSee('2026/2027');

        // Create a new unreferenced academic year via header modal action
        Livewire::test(ListAcademicYears::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'year' => '2027',
                'name' => '2027/2028',
            ])
            ->assertHasNoActionErrors();

        $created = RefAcademicYear::query()->where('year', '2027')->first();
        $this->assertNotNull($created);
        $this->assertSame('2027/2028', $created->name);

        // Edit the newly created academic year
        Livewire::test(ListAcademicYears::class)
            ->callTableAction(EditAction::class, $created, data: [
                'year' => '2027',
                'name' => '2027/2028 Ganjil-Genap',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('2027/2028 Ganjil-Genap', $created->fresh()->name);

        // Guard blocks deleting 2026 because it is referenced by ref_academic_periods
        Livewire::test(ListAcademicYears::class)
            ->callTableAction(DeleteAction::class, $referencedYear);

        $this->assertDatabaseHas('ref_academic_years', ['id' => $referencedYear->getKey()]);

        // Unreferenced 2027 can be deleted cleanly
        Livewire::test(ListAcademicYears::class)
            ->callTableAction(DeleteAction::class, $created);

        $this->assertDatabaseMissing('ref_academic_years', ['id' => $created->getKey()]);
    }

    public function test_monitoring_ruang_returns_200_renders_clickable_links_and_toggles_controls(): void
    {
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $expectedScheduleUrl = sprintf(
            '/academic/list-kelas/%d/jadwal-perkuliahan/%d',
            $this->lectureClass->getKey(),
            $this->todaySession->getKey(),
        );
        $expectedExamUrl = sprintf(
            '/academic/list-kelas/%d/jadwal-ujian/%d/edit',
            $this->lectureClass->getKey(),
            $this->todayExam->getKey(),
        );

        $this->get('/academic/data-monitorruang')
            ->assertOk()
            ->assertSee('Monitoring Ruang')
            ->assertSee('Data Penggunaan Ruangan')
            ->assertSee('Ruang / Jam')
            ->assertSee('R101 - Ruang Kuliah 101')
            ->assertSee('AB1101 - Ekonomi Makro (1A)')
            ->assertSee($expectedScheduleUrl, false)
            ->assertSee($expectedExamUrl, false);

        $today = Carbon::now((string) config('app.timezone', 'Asia/Jakarta'))->toDateString();
        $yesterday = Carbon::parse($today)->subDay()->toDateString();

        $component = Livewire::test(RoomMonitoringPage::class)
            ->assertOk()
            ->assertSet('timeline.date', $today)
            ->assertSet('timeline.total_events', 2)
            ->assertSee($expectedScheduleUrl, false)
            ->assertSee($expectedExamUrl, false);

        // Toggle Jenis Kegiatan: disable Perkuliahan -> only Ujian Kelas remains
        $component->set('filters.show_lecture', false)
            ->assertSet('timeline.total_events', 1)
            ->assertDontSee($expectedScheduleUrl, false)
            ->assertSee($expectedExamUrl, false);

        // Re-enable Perkuliahan
        $component->set('filters.show_lecture', true)
            ->assertSet('timeline.total_events', 2);

        // Step backward to yesterday (no events) then forward back to today (2 events)
        $component->call('previousDay')
            ->assertSet('filters.date', $yesterday)
            ->assertSet('timeline.total_events', 0)
            ->call('nextDay')
            ->assertSet('filters.date', $today)
            ->assertSet('timeline.total_events', 2);
    }

    public function test_rekap_penggunaan_ruang_returns_200_and_aggregates_weekly_hours_cleanly(): void
    {
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->get('/academic/list-rekapruang')
            ->assertOk()
            ->assertSee('Penggunaan Ruang')
            ->assertSee('Rekap Dalam Satuan Jam')
            ->assertSee('Senin')
            ->assertSee('Minggu')
            ->assertSee('R101');

        $component = Livewire::test(RoomUsageRecapPage::class)
            ->assertOk()
            ->assertSet('recap.total_rooms', 2);

        /** @var list<array{key: string, room_label: string, days: array<int, string>}> $rows */
        $rows = $component->get('recap.rows');

        // Row 0: unassigned blank room (2h on Friday, blank on other days)
        $this->assertSame('unassigned', $rows[0]['key']);
        $this->assertSame('', $rows[0]['room_label']);
        $this->assertSame('', $rows[0]['days'][1]);
        $this->assertSame('2', $rows[0]['days'][5]);

        // Row 1: R101 (4h on Monday, 2h on Wednesday, blank on other days)
        $this->assertSame('R101', $rows[1]['room_label']);
        $this->assertSame('4', $rows[1]['days'][1]);
        $this->assertSame('', $rows[1]['days'][2]);
        $this->assertSame('2', $rows[1]['days'][3]);
        $this->assertSame('', $rows[1]['days'][7]);

        // Switching to a period with no scheduled classes displays clean empty state
        $component->set('filters.academic_period_id', $this->olderPeriod->getKey())
            ->assertSet('recap.total_rooms', 0)
            ->assertSee('Belum ada data penggunaan ruang pada periode ini.');
    }
}
