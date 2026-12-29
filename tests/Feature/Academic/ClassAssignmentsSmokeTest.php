<?php

namespace Tests\Feature\Academic;

use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassAssignments;
use App\Filament\Academic\Resources\LectureClasses\Pages\ListLectureClasses;
use App\Models\Academic\LectureClassAssignment;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\LectureClassSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SpmbReferenceSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClassAssignmentsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            CourseCatalogSeeder::class,
            SpmbReferenceSeeder::class,
            LectureClassSeeder::class,
            \Database\Seeders\StudentSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_assignments_admin',
                'email' => 'test_assignments_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_only_approved_students_can_submit_once_before_deadline(): void
    {
        $student = \App\Models\Academic\Student::whereNotNull('user_id')->firstOrFail();
        $class = LectureClass::firstOrFail();
        $enrollment = $class->enrollments()->create([
            'student_id' => $student->id, 'student_nim' => $student->nim, 'student_name' => $student->full_name,
            'krs_status' => 'pending',
        ]);
        $task = new LectureClassAssignment(['title' => 'Essay', 'instructions' => 'Explain', 'due_at' => now()->addDay()]);
        $task->lecture_class_id = $class->id;
        $task->save();
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        $page = \App\Filament\Student\Pages\StudentAssignments::class;
        $this->get('/student')->assertOk()->assertDontSee('Essay');
        Livewire::test($page)->assertCanNotSeeTableRecords([$task]);
        $enrollment->update(['krs_status' => 'approved']);
        $this->get('/student')->assertOk()->assertSee('Essay');
        Livewire::test($page)->assertCanSeeTableRecords([$task])
            ->callTableAction('submit', $task, ['answer' => 'My answer']);
        $this->assertSame('My answer', $task->submissions()->sole()->answer);
        $this->get('/student')->assertOk()->assertDontSee('Essay');
        Livewire::test($page)->assertTableActionHidden('submit', $task);
        $late = $task->replicate();
        $late->due_at = now()->subDay();
        $late->save();
        Livewire::test($page)->assertTableActionHidden('submit', $late)
            ->set('status', 'late')->assertCanSeeTableRecords([$late])->assertCanNotSeeTableRecords([$task])
            ->set('status', 'sent')->assertCanSeeTableRecords([$task])->assertCanNotSeeTableRecords([$late]);
    }

    public function test_only_assigned_lecturers_grade_and_students_see_feedback(): void
    {
        $student = \App\Models\Academic\Student::whereNotNull('user_id')->firstOrFail();
        $lecturer = \App\Models\Academic\Lecturer::whereNotNull('user_id')->firstOrFail();
        $class = LectureClass::firstOrFail();
        $class->enrollments()->create([
            'student_id' => $student->id, 'student_nim' => $student->nim, 'student_name' => $student->full_name,
            'krs_status' => 'approved',
        ]);
        $task = new LectureClassAssignment(['title' => 'Essay', 'instructions' => 'Explain', 'due_at' => now()->addDay()]);
        $task->lecture_class_id = $class->id;
        $task->save();
        $answer = $task->submissions()->create(['student_id' => $student->id, 'answer' => 'Example']);
        $this->actingAs($lecturer->user);
        $page = \App\Filament\Academic\Pages\GradeAssignments::class;
        $class->lecturers()->where('employee_id', $lecturer->id)->delete();
        $proposal = \App\Models\Academic\ThesisProposal::create([
            'student_id' => $student->id, 'topic' => 'Study', 'title' => 'Private proposal 101', 'submission_date' => today(),
        ]);
        $this->get('/academic?service=proposals')->assertOk()->assertDontSee('Private proposal 101');
        $proposal->supervisors()->create(['employee_id' => $lecturer->id, 'sort_order' => 1]);
        $this->get('/academic?service=proposals')->assertOk()->assertSee('Private proposal 101');
        $contractUrl = '/academic?service=contract&lecture='.$class->id;
        $this->get($contractUrl)->assertNotFound();
        $examUrl = '/academic?service=exams&lecture='.$class->id;
        $this->get($examUrl)->assertNotFound();
        Livewire::test($page)->assertCanNotSeeTableRecords([$answer])
            ->set('taskClassId', $class->id)->assertDontSee('Explain')
            ->mountAction('assignment')->assertForbidden();
        $this->get('/academic')->assertOk()->assertDontSee(__('lecturer_home.pending_tasks'));
        $forum = \App\Livewire\Academic\ClassForum::class;
        Livewire::test($forum, ['lectureId' => $class->id])->assertForbidden();
        $class->lecturers()->create(['employee_id' => $lecturer->id]);
        Livewire::test($forum, ['lectureId' => $class->id])->set('title', 'Discuss chapter 4')
            ->set('body', 'Class question')->call('post')->assertSee('Class question');
        Livewire::test($forum, ['lectureId' => $class->id])
            ->set('search', 'chapter 4')->assertSee('Discuss chapter 4')
            ->set('search', 'unrelated discussion term')->assertDontSee('Discuss chapter 4')
            ->call('loadMore')->assertSet('threadLimit', 40)
            ->set('search', 'chapter 4')->assertSet('threadLimit', 20);

        $topicId = \Illuminate\Support\Facades\DB::table('class_forum_posts')->where('lecture_class_id', $class->id)->value('id');
        $this->get('/academic?service=forum&lecture='.$class->id)->assertOk()->assertSee('Discuss chapter 4');
        $this->get('/academic')->assertOk()->assertSee(__('lecturer_home.pending_tasks'));
        $class->update(['contract_content' => '<p>Contract terms 101</p>']);
        $this->get($contractUrl)->assertOk()->assertSee('Contract terms 101');
        $session = $class->sessions()->create([
            'session_number' => 98, 'session_date' => today(), 'start_time' => '10:15', 'end_time' => '11:30',
            'planned_topic' => '<p>Scheduled lecture 98</p>',
        ]);
        $session->update(['material_url' => 'https://example.org/course-notes', 'material_attachments' => ['materials/week98.pdf']]);
        $archive = '/academic?service=materials&lecture='.$class->id;
        $this->get($archive)->assertOk()->assertSee('week98.pdf')->assertSee('https://example.org/course-notes');
        $session->update(['material_url' => 'javascript:invalid']);
        $class->lecturers()->where('employee_id', $lecturer->id)->update(['sks_load' => 1.5]);
        \Livewire\Livewire::withQueryParams(['service' => 'workload', 'semester' => $class->ref_academic_period_id])
            ->test(\App\Filament\Academic\Dashboard::class)
            ->assertOk()->assertSee('1.50 SKS')->assertSee(__('lecturer_home.total_load'));
        \Livewire\Livewire::withQueryParams(['service' => 'workload', 'semester' => 999999])
            ->test(\App\Filament\Academic\Dashboard::class)->assertNotFound();
        $this->get($archive)->assertOk()->assertDontSee('javascript:invalid');
        \Illuminate\Support\Facades\Storage::fake('public');
        $materials = Livewire::test(\App\Livewire\Academic\LecturerMaterialsEditor::class, ['lectureId' => $class->id])
            ->set('sessionId', $session->id)
            ->set('url', 'javascript:invalid')->call('save')->assertHasErrors('url')
            ->set('url', 'https://example.org/new-notes')
            ->set('file', \Illuminate\Http\UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'))
            ->call('save')->assertHasNoErrors();
        $session->refresh();
        $this->assertSame('https://example.org/new-notes', $session->material_url);
        $this->assertCount(2, $session->material_attachments);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($session->material_attachments[1]);
        $materials->set('sessionId', -1)->set('url', 'https://example.org/invalid-session')->call('save')->assertNotFound();
        $agenda = '/academic?service=timetable&semester='.$class->ref_academic_period_id;
        $this->get($agenda)->assertOk()->assertSee('Scheduled lecture 98')->assertDontSee('<p>Scheduled lecture 98</p>');
        $this->get($agenda.'&week='.today()->addWeek()->toDateString())->assertOk()->assertDontSee('Scheduled lecture 98');
        $this->get($agenda.'&week=semester')->assertOk()->assertSee('Scheduled lecture 98');
        $exam = $class->exams()->create([
            'exam_type' => 'uts', 'group_number' => 91, 'exam_date' => today(), 'start_time' => '09:15', 'end_time' => '11:30',
        ]);
        $exam->participants()->create([
            'lecture_class_enrollment_id' => $class->enrollments()->where('student_id', $student->id)->firstOrFail()->id,
            'seat_number' => 17,
        ]);
        $this->get($examUrl)->assertOk()->assertSee('UTS')->assertSee('09:15 - 11:30')->assertSee($student->nim);
        $this->get('/academic?service=agenda&week='.today()->toDateString())->assertOk()
            ->assertSee(__('lecturer_home.agenda'))->assertSee('Scheduled lecture 98')->assertSee('UTS');
        $this->get('/academic?service=agenda&week='.today()->addWeek()->toDateString())->assertOk()
            ->assertDontSee('Scheduled lecture 98');
        $calendar = $this->get(route('academic.lecturer.agenda.export', ['week' => today()->toDateString()]))
            ->assertOk()->assertDownload('agenda-'.today()->startOfWeek(1)->toDateString().'.ics');
        $this->assertStringContainsString('BEGIN:VCALENDAR', $calendar->getContent());
        $this->assertStringContainsString('BEGIN:VEVENT', $calendar->getContent());
        $this->assertStringContainsString('Scheduled lecture 98', str_replace("\r\n ", '', $calendar->getContent()));
        $this->get(route('academic.lecturer.agenda.export', ['week' => 'invalid']))->assertSessionHasErrors('week');
        Livewire::test($page)->assertSee('class="campus lecturer-workspace"', false)
            ->set('taskClassId', $class->id)->assertSee('Explain')
            ->set('taskId', $task->id)->assertSee($student->full_name);
        Livewire::test(\App\Livewire\Academic\LecturerSubmissionGrader::class, ['classId' => $class->id])
            ->set('search', $student->nim)->assertSee($student->full_name)
            ->call('edit', $answer->id)->set('score', 101)->call('save')->assertHasErrors('score')
            ->set('score', 85)->set('feedback', 'Well argued')->call('save')->assertHasNoErrors();
        $this->get('/academic')->assertOk()->assertDontSee(__('lecturer_home.pending_tasks'));
        $this->assertEquals(85, $answer->refresh()->score);
        $this->assertEquals($lecturer->id, $answer->graded_by);

        $lecturer->user->unitScopes()->firstOrCreate(['study_program_id' => $class->study_program_id]);
        $lecturer->user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('Update:LectureClass', 'web'));
        $data = ['title' => 'Lab report', 'instructions' => 'Describe results', 'due_at' => now()->addDays(3)->format('Y-m-d H:i:s')];
        $portal = Livewire::test($page)->set('taskClassId', $class->id)
            ->call('editTask')->set('taskForm', $data)->call('saveTask')->assertHasNoErrors()->assertSee('Lab report');
        $created = LectureClassAssignment::where('title', 'Lab report')->sole();
        $this->assertEquals($class->id, $created->lecture_class_id);
        $portal->call('editTask', $created->id)->set('taskForm.title', 'Updated report')
            ->call('saveTask')->assertHasNoErrors()->assertSee('Updated report');
        $this->actingAs($student->user);
        Filament::setCurrentPanel(Filament::getPanel('student'));
        Livewire::test(\App\Filament\Student\Pages\StudentAssignments::class)->assertSee('Well argued');
        Livewire::test(\App\Filament\Student\Pages\StudentForum::class)->set('lectureId', $class->id)->assertSee('Discuss chapter 4');
        Livewire::test($forum, ['lectureId' => $class->id])->set("replies.$topicId", 'Student reply')
            ->call('post', $topicId)->assertSee('Student reply');
    }

    public function test_stale_attendance_does_not_replace_a_newer_answer(): void
    {
        $class = LectureClass::firstOrFail();
        $student = \App\Models\Academic\Student::firstOrFail();
        $class->enrollments()->create([
            'student_id' => $student->id, 'student_nim' => $student->nim, 'student_name' => $student->full_name,
        ]);
        $session = $class->sessions()->create([
            'session_number' => 99, 'session_date' => today(), 'start_time' => '08:00', 'end_time' => '09:00',
            'status' => \App\Models\Academic\LectureClassSession::STATUS_COMPLETED,
        ]);
        $service = app(\App\Services\Academic\LectureClassAttendanceService::class);
        $data = $service->getSessionAttendanceModalData($class, $session);
        $version = hash('sha256', serialize($data));
        $data['students'][0]['status'] = 'present';
        $service->saveSessionAttendance($class, $session, $data['lecturers'], $data['students'], $version);
        $data['students'][0]['status'] = 'absent';
        try {
            $service->saveSessionAttendance($class, $session, $data['lecturers'], $data['students'], $version);
            $this->fail('A stale attendance form must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertSame('present', $session->studentAttendances()->sole()->status);
        }
    }

    public function test_class_assignments_are_scoped_and_prerequisites_open(): void
    {
        $class = LectureClass::firstOrFail();
        $other = LectureClass::whereKeyNot($class->id)->firstOrFail();
        $data = ['title' => 'Essay', 'instructions' => 'Write a summary', 'due_at' => '2030-04-01 10:00:00'];
        $page = Livewire::test(ManageLectureClassAssignments::class, ['record' => $class->id])
            ->assertOk()
            ->callTableAction('create', data: $data)
            ->assertHasNoTableActionErrors();

        $task = LectureClassAssignment::sole();
        $this->assertEquals($class->id, $task->lecture_class_id);
        Livewire::test(ManageLectureClassAssignments::class, ['record' => $other->id])
            ->assertCanNotSeeTableRecords([$task]);

        $page->callTableAction('edit', $task, ['title' => 'Revised'] + $data);
        $this->assertSame('Revised', $task->refresh()->title);
        $page->callTableAction('delete', $task);
        $this->assertModelMissing($task);

        Livewire::test(ListLectureClasses::class)
            ->mountTableAction('prerequisites', $class)
            ->assertActionMounted(\Filament\Actions\Testing\TestAction::make('prerequisites')->table($class));
    }
}
