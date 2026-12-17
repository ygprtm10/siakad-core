<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Clusters\LectureReference\Resources\AttendanceStatuses\AttendanceStatusResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\AttendanceStatuses\Pages\ManageAttendanceStatuses;
use App\Filament\Academic\Clusters\LectureReference\Resources\ClassSections\ClassSectionResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\ClassSections\Pages\ManageClassSections;
use App\Filament\Academic\Clusters\LectureReference\Resources\CourseGroups\CourseGroupResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\CourseGroups\Pages\ManageCourseGroups;
use App\Filament\Academic\Clusters\LectureReference\Resources\CourseTypes\CourseTypeResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\CourseTypes\Pages\ManageCourseTypes;
use App\Filament\Academic\Clusters\LectureReference\Resources\GradeComponents\GradeComponentResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\GradeComponents\Pages\ManageGradeComponents;
use App\Filament\Academic\Clusters\LectureReference\Resources\LectureGroups\LectureGroupResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\LectureGroups\Pages\ManageLectureGroups;
use App\Filament\Academic\Clusters\LectureReference\Resources\MeetingTypes\MeetingTypeResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\MeetingTypes\Pages\ManageMeetingTypes;
use App\Filament\Academic\Clusters\LectureReference\Resources\RequiredElectiveGroups\Pages\ManageRequiredElectiveGroups;
use App\Filament\Academic\Clusters\LectureReference\Resources\RequiredElectiveGroups\RequiredElectiveGroupResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\ScienceFields\Pages\ManageScienceFields;
use App\Filament\Academic\Clusters\LectureReference\Resources\ScienceFields\ScienceFieldResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\SupportingActivityTypes\Pages\ManageSupportingActivityTypes;
use App\Filament\Academic\Clusters\LectureReference\Resources\SupportingActivityTypes\SupportingActivityTypeResource;
use App\Filament\Academic\Clusters\LectureReference\Resources\TimeSlots\Pages\ManageTimeSlots;
use App\Filament\Academic\Clusters\LectureReference\Resources\TimeSlots\TimeSlotResource;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Filament\Academic\Resources\AcademicActivities\AcademicActivityResource;
use App\Filament\Academic\Resources\Classrooms\ClassroomResource;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefAttendanceStatus;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefCourseGroup;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\RefGradeComponent;
use App\Models\Reference\RefLectureGroup;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\RefRequiredElectiveGroup;
use App\Models\Reference\RefScienceField;
use App\Models\Reference\RefSupportingActivityType;
use App\Models\Reference\RefTimeSlot;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LectureReferenceSeeder;
use Database\Seeders\ReferenceSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comprehensive Feature & Livewire tests for all 11 SIM Akademik (/academic)
 * Data Pelengkap > Perkuliahan (LectureReferenceCluster) resources:
 * 1. Jenis Mata Kuliah (CourseTypeResource — ms-jenismk)
 * 2. Kelompok Mata Kuliah (CourseGroupResource — ms-kelompokmk)
 * 3. Bidang Ilmu (ScienceFieldResource — ms-bidangilmu)
 * 4. Unsur Nilai (GradeComponentResource — ms-refnilai)
 * 5. Kelas Perkuliahan (ClassSectionResource — ms-kelasperkuliahan)
 * 6. Slot Waktu (TimeSlotResource — ms-slotwaktu)
 * 7. Status Hadir (AttendanceStatusResource — ms-statushadir)
 * 8. Jenis Pertemuan (MeetingTypeResource — ms-jenispertemuan)
 * 9. Kelompok Perkuliahan (LectureGroupResource — ms-kelompokperkuliahan)
 * 10. Grup MK Wajib Pilihan (RequiredElectiveGroupResource — ms-grupmk)
 * 11. Jenis Kegiatan Pendukung (SupportingActivityTypeResource — ms-jeniskegiatan)
 */
class LectureReferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_academic_panel_registers_lecture_reference_cluster_and_nine_resources_in_sevima_order(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $panel = Filament::getPanel('academic');

        // Confirm /academic preserves sidebar navigation (not top navigation).
        $this->assertFalse($panel->hasTopNavigation());

        // Confirm cluster metadata under Data Pelengkap (sort 2, right after Perguruan Tinggi).
        $this->assertSame('Data Pelengkap', LectureReferenceCluster::getNavigationGroup());
        $this->assertSame(2, LectureReferenceCluster::getNavigationSort());
        $this->assertSame('Perkuliahan', LectureReferenceCluster::getNavigationLabel());
        $this->assertSame('Perkuliahan', LectureReferenceCluster::getClusterBreadcrumb());

        $expectedResources = [
            [CourseTypeResource::class, 1, 'Jenis Mata Kuliah', 'ms-jenismk'],
            [CourseGroupResource::class, 2, 'Kelompok Mata Kuliah', 'ms-kelompokmk'],
            [ScienceFieldResource::class, 3, 'Bidang Ilmu', 'ms-bidangilmu'],
            [GradeComponentResource::class, 4, 'Unsur Nilai', 'ms-refnilai'],
            [ClassSectionResource::class, 5, 'Kelas Perkuliahan', 'ms-kelasperkuliahan'],
            [TimeSlotResource::class, 6, 'Slot Waktu', 'ms-slotwaktu'],
            [AttendanceStatusResource::class, 7, 'Status Hadir', 'ms-statushadir'],
            [MeetingTypeResource::class, 8, 'Jenis Pertemuan', 'ms-jenispertemuan'],
            [LectureGroupResource::class, 9, 'Kelompok Perkuliahan', 'ms-kelompokperkuliahan'],
            [RequiredElectiveGroupResource::class, 10, 'Grup MK Wajib Pilihan', 'ms-grupmk'],
            [SupportingActivityTypeResource::class, 11, 'Jenis Kegiatan Pendukung', 'ms-jeniskegiatan'],
        ];

        foreach ($expectedResources as [$resourceClass, $sort, $label, $slug]) {
            $this->assertSame(LectureReferenceCluster::class, $resourceClass::getCluster());
            $this->assertSame($sort, $resourceClass::getNavigationSort());
            $this->assertSame($label, $resourceClass::getNavigationLabel());
            $this->assertSame($slug, $resourceClass::getSlug());

            $this->actingAs($superAdmin)
                ->get($resourceClass::getUrl('index', panel: 'academic'))
                ->assertOk();
        }

        // Confirm cluster root redirects cleanly to first sub-resource (Jenis Mata Kuliah).
        $this->actingAs($superAdmin)
            ->get(LectureReferenceCluster::getUrl(panel: 'academic'))
            ->assertRedirect(CourseTypeResource::getUrl('index', panel: 'academic'));

        // Confirm RoleMenuAccessService discovers all 9 resources under /academic.
        $academicMenuClasses = collect(app(RoleMenuAccessService::class)->discoverPanelMenus('academic'))
            ->pluck('entity_class')
            ->filter()
            ->all();

        foreach ($expectedResources as [$resourceClass]) {
            $this->assertContains($resourceClass, $academicMenuClasses);
        }
    }

    public function test_seeders_populate_all_nine_lecture_reference_catalogs_idempotently(): void
    {
        $this->assertSame(8, RefCourseType::query()->count());
        $this->assertDatabaseHas('ref_course_types', ['code' => 'A', 'name' => 'Kuliah', 'is_system' => false]);
        $this->assertDatabaseHas('ref_course_types', ['code' => 'S', 'name' => 'Skripsi', 'is_system' => true]);

        $this->assertSame(9, RefCourseGroup::query()->count());
        foreach (['MBB', 'MIKT', 'MKB', 'MKDK', 'MKK', 'MKKD', 'MPB', 'MPK', 'MPKK'] as $code) {
            $this->assertDatabaseHas('ref_course_groups', ['code' => $code]);
        }

        $this->assertSame(10, RefScienceField::query()->count());
        $this->assertDatabaseHas('ref_science_fields', ['code' => '111', 'name' => 'Fisika']);
        $this->assertDatabaseHas('ref_science_fields', ['code' => '123', 'name' => 'Ilmu Komputer']);
        $this->assertDatabaseHas('ref_science_fields', ['code' => '132', 'name' => 'Geografi']);

        $this->assertSame(13, RefGradeComponent::query()->count());
        $this->assertDatabaseHas('ref_grade_components', [
            'code' => '1',
            'name' => 'TUGAS INDIVIDU',
            'short_name' => 'TGINV',
            'evaluation_method' => 'Kognitif/Pengetahuan - Tugas',
        ]);
        $this->assertDatabaseHas('ref_grade_components', [
            'code' => '6',
            'name' => 'KEHADIRAN',
            'short_name' => 'ABS',
            'evaluation_method' => 'Aktivitas Partisipatif',
        ]);
        $this->assertDatabaseHas('ref_grade_components', ['code' => '13', 'name' => 'QUIZ', 'short_name' => 'QZ']);

        $this->assertSame(4, RefClassSection::query()->count());
        $this->assertDatabaseHas('ref_class_sections', ['code' => 'A', 'name' => 'Kelas A']);
        $this->assertDatabaseHas('ref_class_sections', ['code' => 'D', 'name' => 'Kelas D']);

        $this->assertGreaterThanOrEqual(18, RefTimeSlot::query()->count());
        $this->assertDatabaseHas('ref_time_slots', ['slot_time' => '06:00', 'time_period' => 'morning']);
        $this->assertDatabaseHas('ref_time_slots', ['slot_time' => '12:00', 'time_period' => 'afternoon']);
        $this->assertDatabaseHas('ref_time_slots', ['slot_time' => '18:00', 'time_period' => 'evening']);

        $this->assertSame(4, RefAttendanceStatus::query()->count());
        $this->assertDatabaseHas('ref_attendance_statuses', [
            'code' => 'A',
            'name' => 'Alfa',
            'is_counted_present' => false,
            'applies_to_lecturer' => true,
            'applies_to_student' => true,
            'is_system' => true,
        ]);
        $this->assertDatabaseHas('ref_attendance_statuses', [
            'code' => 'H',
            'name' => 'Hadir',
            'is_counted_present' => true,
            'applies_to_lecturer' => true,
            'applies_to_student' => true,
            'is_system' => true,
        ]);

        $this->assertSame(5, RefMeetingType::query()->count());
        $this->assertDatabaseHas('ref_meeting_types', ['code' => 'K', 'name' => 'Kuliah', 'is_exam' => false, 'counts_as_meeting' => true, 'is_system' => true]);
        $this->assertDatabaseHas('ref_meeting_types', ['code' => 'UTS', 'is_exam' => true, 'is_system' => true]);
        $this->assertDatabaseHas('ref_meeting_types', ['code' => 'UAS', 'is_exam' => true, 'is_system' => true]);

        $this->assertSame(3, RefLectureGroup::query()->count());

        // ref_required_elective_groups intentionally remains empty by default (SEVIMA empty state).
        $this->assertSame(0, RefRequiredElectiveGroup::query()->count());

        // ref_supporting_activity_types seeds all 10 protected system rows (A01-A10).
        $expectedSupportingTypes = [
            'A01' => 'Kuliah Kerja Nyata',
            'A02' => 'Kerja Praktek/PKL',
            'A03' => 'Magang/Praktik Kerja (Kampus Berdampak)',
            'A04' => 'Asistensi Mengajar di Satuan Pendidikan (Kampus Berdampak)',
            'A05' => 'Penelitian/Riset (Kampus Berdampak)',
            'A06' => 'Proyek Kemanusiaan (Kampus Berdampak)',
            'A07' => 'Kegiatan Wirausaha (Kampus Berdampak)',
            'A08' => 'Studi/Proyek Independen (Kampus Berdampak)',
            'A09' => 'Membangun Desa/Kuliah Kerja Nyata Tematik (Kampus Berdampak)',
            'A10' => 'Pertukaran Pelajar (Kampus Berdampak)',
        ];

        $this->assertSame(10, RefSupportingActivityType::query()->count());
        foreach ($expectedSupportingTypes as $code => $name) {
            $this->assertDatabaseHas('ref_supporting_activity_types', [
                'code' => $code,
                'name' => $name,
                'is_system' => true,
            ]);
        }

        $snapshot = [
            'course_types' => RefCourseType::query()->count(),
            'course_groups' => RefCourseGroup::query()->count(),
            'science_fields' => RefScienceField::query()->count(),
            'grade_components' => RefGradeComponent::query()->count(),
            'class_sections' => RefClassSection::query()->count(),
            'time_slots' => RefTimeSlot::query()->count(),
            'attendance_statuses' => RefAttendanceStatus::query()->count(),
            'meeting_types' => RefMeetingType::query()->count(),
            'lecture_groups' => RefLectureGroup::query()->count(),
            'required_elective_groups' => RefRequiredElectiveGroup::query()->count(),
            'supporting_activity_types' => RefSupportingActivityType::query()->count(),
        ];

        // Re-running seeders must remain strictly idempotent.
        $this->seed(LectureReferenceSeeder::class);
        $this->seed(ReferenceSeeder::class);

        $this->assertSame($snapshot['course_types'], RefCourseType::query()->count());
        $this->assertSame($snapshot['course_groups'], RefCourseGroup::query()->count());
        $this->assertSame($snapshot['science_fields'], RefScienceField::query()->count());
        $this->assertSame($snapshot['grade_components'], RefGradeComponent::query()->count());
        $this->assertSame($snapshot['class_sections'], RefClassSection::query()->count());
        $this->assertSame($snapshot['time_slots'], RefTimeSlot::query()->count());
        $this->assertSame($snapshot['attendance_statuses'], RefAttendanceStatus::query()->count());
        $this->assertSame($snapshot['meeting_types'], RefMeetingType::query()->count());
        $this->assertSame($snapshot['lecture_groups'], RefLectureGroup::query()->count());
        $this->assertSame($snapshot['required_elective_groups'], RefRequiredElectiveGroup::query()->count());
        $this->assertSame($snapshot['supporting_activity_types'], RefSupportingActivityType::query()->count());
    }

    public function test_course_type_crud_and_system_delete_guard(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $skripsi = RefCourseType::query()->where('code', 'S')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(CourseTypeResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Jenis Mata Kuliah')
            ->assertSee('Kode')
            ->assertSee('Nama Jenis Mata Kuliah')
            ->assertSee('Skripsi');

        $livewire = Livewire::test(ManageCourseTypes::class)
            ->assertOk()
            ->assertTableActionHidden(DeleteAction::class, $skripsi)
            ->callAction(CreateAction::class, data: [
                'code' => 'KKN',
                'name' => 'Kuliah Kerja Nyata',
            ])
            ->assertHasNoActionErrors();

        $created = RefCourseType::query()->where('code', 'KKN')->firstOrFail();
        $this->assertFalse($created->is_system);

        $livewire
            ->assertTableActionVisible(DeleteAction::class, $created)
            ->callTableAction(EditAction::class, $created, data: [
                'code' => 'KKN',
                'name' => 'Kuliah Kerja Nyata Tematik',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Kuliah Kerja Nyata Tematik', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_course_types', ['id' => $created->getKey()]);

        // Policy & model delete guards must prevent deleting core system rows.
        $this->assertFalse($superAdmin->can('delete', $skripsi));
        $this->assertFalse($skripsi->delete());
        $this->assertDatabaseHas('ref_course_types', ['id' => $skripsi->getKey()]);
    }

    public function test_course_group_and_science_field_crud_and_search(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        // 1. Course Groups (Kelompok Mata Kuliah).
        $this->actingAs($superAdmin)
            ->get(CourseGroupResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Kelompok Mata Kuliah')
            ->assertSee('Nama Kelompok Mata Kuliah');

        $groupLivewire = Livewire::test(ManageCourseGroups::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'MKU',
                'name' => 'Mata Kuliah Umum',
            ])
            ->assertHasNoActionErrors();

        $group = RefCourseGroup::query()->where('code', 'MKU')->firstOrFail();

        $groupLivewire->callTableAction(EditAction::class, $group, data: [
            'code' => 'MKU',
            'name' => 'Mata Kuliah Umum Wajib',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Mata Kuliah Umum Wajib', $group->fresh()->name);

        $groupLivewire->callTableAction(DeleteAction::class, $group)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_course_groups', ['id' => $group->getKey()]);

        // 2. Science Fields (Bidang Ilmu) — searchable table + modal CRUD.
        $fisika = RefScienceField::query()->where('code', '111')->firstOrFail();
        $ilmuKomputer = RefScienceField::query()->where('code', '123')->firstOrFail();

        $fieldLivewire = Livewire::test(ManageScienceFields::class)
            ->assertOk()
            ->searchTable('Ilmu Komputer')
            ->assertCanSeeTableRecords([$ilmuKomputer])
            ->assertCanNotSeeTableRecords([$fisika])
            ->searchTable('')
            ->callAction(CreateAction::class, data: [
                'code' => '141',
                'name' => 'Kecerdasan Buatan Terapan',
            ])
            ->assertHasNoActionErrors();

        $field = RefScienceField::query()->where('code', '141')->firstOrFail();

        $fieldLivewire->callTableAction(EditAction::class, $field, data: [
            'code' => '141',
            'name' => 'Kecerdasan Buatan dan Robotika',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Kecerdasan Buatan dan Robotika', $field->fresh()->name);

        $fieldLivewire->callTableAction(DeleteAction::class, $field)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_science_fields', ['id' => $field->getKey()]);
    }

    public function test_grade_component_crud_and_evaluation_method_options(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(GradeComponentResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Unsur Nilai')
            ->assertSee('Nama Unsur')
            ->assertSee('Nama Singkat')
            ->assertSee('Kelompok Unsur')
            ->assertSee('Metode Evaluasi')
            ->assertSee('TUGAS INDIVIDU');

        $livewire = Livewire::test(ManageGradeComponents::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '14',
                'name' => 'PROYEK AKHIR SEMESTER',
                'short_name' => 'PRYK',
                'component_group' => 'Hasil Proyek',
                'evaluation_method' => 'Hasil Proyek',
            ])
            ->assertHasNoActionErrors();

        $created = RefGradeComponent::query()->where('code', '14')->firstOrFail();
        $this->assertSame('PRYK', $created->short_name);
        $this->assertSame('Hasil Proyek', $created->component_group);
        $this->assertSame('Hasil Proyek', $created->evaluation_method);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '14',
            'name' => 'PROYEK TERPADU',
            'short_name' => 'PRYT',
            'component_group' => 'Kognitif/Pengetahuan',
            'evaluation_method' => 'Kognitif/Pengetahuan - Quiz',
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('PROYEK TERPADU', $created->name);
        $this->assertSame('Kognitif/Pengetahuan - Quiz', $created->evaluation_method);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_grade_components', ['id' => $created->getKey()]);
    }

    public function test_class_section_crud_coexists_separately_from_physical_classroom_resource(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $existingClassroomCount = RefClassroom::query()->count();
        $this->assertGreaterThan(0, $existingClassroomCount);

        // Both Ruang Kuliah (ref_classrooms) and Kelas Perkuliahan (ref_class_sections) remain distinct and accessible.
        $this->assertNotSame(ClassroomResource::getModel(), ClassSectionResource::getModel());
        $this->actingAs($superAdmin)
            ->get(ClassroomResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Ruang Kuliah');

        $this->actingAs($superAdmin)
            ->get(ClassSectionResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Kelas Perkuliahan')
            ->assertSee('Kode Kelas')
            ->assertSee('Nama Kelas')
            ->assertSee('Kelas A');

        $livewire = Livewire::test(ManageClassSections::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'E',
                'name' => 'Kelas E',
            ])
            ->assertHasNoActionErrors();

        $section = RefClassSection::query()->where('code', 'E')->firstOrFail();

        $livewire->callTableAction(EditAction::class, $section, data: [
            'code' => 'E',
            'name' => 'Kelas E Ekstensi',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Kelas E Ekstensi', $section->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $section)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_class_sections', ['id' => $section->getKey()]);

        // Physical ref_classrooms records remain completely untouched.
        $this->assertSame($existingClassroomCount, RefClassroom::query()->count());
    }

    public function test_time_slot_accepts_hh_mm_auto_derives_period_sorts_chronologically_and_filters_tabs(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(TimeSlotResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Slot Waktu')
            ->assertSee('Waktu')
            ->assertSee('Periode')
            ->assertSee('Waktu Pagi (06:00–12:00)')
            ->assertSee('Waktu Siang (12:00–18:00)')
            ->assertSee('Waktu Malam (18:00–24:00)');

        $livewire = Livewire::test(ManageTimeSlots::class)->assertOk();

        // Create morning, afternoon, and evening slots using HH:MM (and HH:MM:SS normalized).
        $livewire->callAction(CreateAction::class, data: ['slot_time' => '07:30'])
            ->assertHasNoActionErrors();
        $livewire->callAction(CreateAction::class, data: ['slot_time' => '13:45:00'])
            ->assertHasNoActionErrors();
        $livewire->callAction(CreateAction::class, data: ['slot_time' => '19:15'])
            ->assertHasNoActionErrors();

        $morningSlot = RefTimeSlot::query()->where('slot_time', '07:30')->firstOrFail();
        $afternoonSlot = RefTimeSlot::query()->where('slot_time', '13:45')->firstOrFail();
        $eveningSlot = RefTimeSlot::query()->where('slot_time', '19:15')->firstOrFail();

        $this->assertSame(RefTimeSlot::PERIOD_MORNING, $morningSlot->time_period);
        $this->assertSame(RefTimeSlot::PERIOD_AFTERNOON, $afternoonSlot->time_period);
        $this->assertSame(RefTimeSlot::PERIOD_EVENING, $eveningSlot->time_period);

        // Verify tabs filter each time_period cleanly.
        $livewire
            ->set('activeTab', RefTimeSlot::PERIOD_MORNING)
            ->assertCanSeeTableRecords([$morningSlot])
            ->assertCanNotSeeTableRecords([$afternoonSlot, $eveningSlot])
            ->set('activeTab', RefTimeSlot::PERIOD_AFTERNOON)
            ->assertCanSeeTableRecords([$afternoonSlot])
            ->assertCanNotSeeTableRecords([$morningSlot, $eveningSlot])
            ->set('activeTab', RefTimeSlot::PERIOD_EVENING)
            ->assertCanSeeTableRecords([$eveningSlot])
            ->assertCanNotSeeTableRecords([$morningSlot, $afternoonSlot])
            ->set('activeTab', 'all');

        // Verify updating slot_time re-derives time_period automatically.
        $livewire->callTableAction(EditAction::class, $morningSlot, data: [
            'slot_time' => '21:15',
        ])->assertHasNoTableActionErrors();

        $morningSlot->refresh();
        $this->assertSame('21:15', $morningSlot->slot_time);
        $this->assertSame(RefTimeSlot::PERIOD_EVENING, $morningSlot->time_period);

        // Verify deletion works.
        $livewire->callTableAction(DeleteAction::class, $morningSlot)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_time_slots', ['id' => $morningSlot->getKey()]);
    }

    public function test_attendance_status_and_meeting_type_crud_with_system_delete_guards(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        // 1. Attendance Statuses (Status Hadir).
        $hadir = RefAttendanceStatus::query()->where('code', 'H')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(AttendanceStatusResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Status Hadir')
            ->assertSee('Terhitung Hadir?')
            ->assertSee('Berlaku Untuk Dosen?')
            ->assertSee('Berlaku Untuk Mahasiswa?');

        $attendanceLivewire = Livewire::test(ManageAttendanceStatuses::class)
            ->assertOk()
            ->assertTableActionHidden(DeleteAction::class, $hadir)
            ->callAction(CreateAction::class, data: [
                'code' => 'D',
                'name' => 'Dispensasi',
                'is_counted_present' => true,
                'applies_to_lecturer' => false,
                'applies_to_student' => true,
            ])
            ->assertHasNoActionErrors();

        $dispensasi = RefAttendanceStatus::query()->where('code', 'D')->firstOrFail();
        $this->assertTrue($dispensasi->is_counted_present);
        $this->assertFalse($dispensasi->applies_to_lecturer);
        $this->assertTrue($dispensasi->applies_to_student);
        $this->assertFalse($dispensasi->is_system);

        $attendanceLivewire
            ->assertTableActionVisible(DeleteAction::class, $dispensasi)
            ->callTableAction(EditAction::class, $dispensasi, data: [
                'code' => 'D',
                'name' => 'Dispensasi Akademik',
                'is_counted_present' => true,
                'applies_to_lecturer' => true,
                'applies_to_student' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Dispensasi Akademik', $dispensasi->fresh()->name);
        $this->assertTrue($dispensasi->fresh()->applies_to_lecturer);

        $attendanceLivewire->callTableAction(DeleteAction::class, $dispensasi)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_attendance_statuses', ['id' => $dispensasi->getKey()]);

        // System attendance status cannot be deleted.
        $this->assertFalse($superAdmin->can('delete', $hadir));
        $this->assertFalse($hadir->delete());
        $this->assertDatabaseHas('ref_attendance_statuses', ['id' => $hadir->getKey()]);

        // 2. Meeting Types (Jenis Pertemuan).
        $uts = RefMeetingType::query()->where('code', 'UTS')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(MeetingTypeResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Jenis Pertemuan')
            ->assertSee('Termasuk Ujian?')
            ->assertSee('Terhitung Pertemuan?');

        $meetingLivewire = Livewire::test(ManageMeetingTypes::class)
            ->assertOk()
            ->assertTableActionHidden(DeleteAction::class, $uts)
            ->callAction(CreateAction::class, data: [
                'code' => 'SEM',
                'name' => 'Seminar Kelas',
                'short_name' => 'SEM',
                'is_exam' => false,
                'counts_as_meeting' => true,
            ])
            ->assertHasNoActionErrors();

        $seminar = RefMeetingType::query()->where('code', 'SEM')->firstOrFail();
        $this->assertFalse($seminar->is_exam);
        $this->assertTrue($seminar->counts_as_meeting);
        $this->assertFalse($seminar->is_system);

        $meetingLivewire
            ->assertTableActionVisible(DeleteAction::class, $seminar)
            ->callTableAction(EditAction::class, $seminar, data: [
                'code' => 'SEM',
                'name' => 'Seminar Proposal',
                'short_name' => 'SEMP',
                'is_exam' => true,
                'counts_as_meeting' => false,
            ])
            ->assertHasNoTableActionErrors();

        $seminar->refresh();
        $this->assertSame('Seminar Proposal', $seminar->name);
        $this->assertTrue($seminar->is_exam);
        $this->assertFalse($seminar->counts_as_meeting);

        $meetingLivewire->callTableAction(DeleteAction::class, $seminar)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_meeting_types', ['id' => $seminar->getKey()]);

        // System meeting type cannot be deleted.
        $this->assertFalse($superAdmin->can('delete', $uts));
        $this->assertFalse($uts->delete());
        $this->assertDatabaseHas('ref_meeting_types', ['id' => $uts->getKey()]);
    }

    public function test_lecture_group_ordering_and_modal_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(LectureGroupResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Kelompok Perkuliahan')
            ->assertSee('Urutan')
            ->assertSee('Nama Kelompok');

        $livewire = Livewire::test(ManageLectureGroups::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'sort_order' => 4,
                'name' => 'Kelompok 4',
            ])
            ->assertHasNoActionErrors();

        $created = RefLectureGroup::query()->where('sort_order', 4)->firstOrFail();

        $ordered = RefLectureGroup::query()->orderBy('sort_order', 'asc')->get();
        $livewire->assertCanSeeTableRecords($ordered, inOrder: true);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'sort_order' => 5,
            'name' => 'Kelompok Praktikum Khusus',
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame(5, $created->sort_order);
        $this->assertSame('Kelompok Praktikum Khusus', $created->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_lecture_groups', ['id' => $created->getKey()]);
    }

    public function test_required_elective_group_crud_and_separation_from_course_groups(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $existingCourseGroupCount = RefCourseGroup::query()->count();
        $this->assertGreaterThan(0, $existingCourseGroupCount);
        $this->assertNotSame(CourseGroupResource::getModel(), RequiredElectiveGroupResource::getModel());

        // Table starts empty by default (matching SEVIMA empty state).
        $this->assertSame(0, RefRequiredElectiveGroup::query()->count());

        $this->actingAs($superAdmin)
            ->get(RequiredElectiveGroupResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Grup MK Wajib Pilihan')
            ->assertSee('Nama Grup MK');

        $livewire = Livewire::test(ManageRequiredElectiveGroups::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'name' => 'Grup Pilihan Rekayasa Perangkat Lunak',
            ])
            ->assertHasNoActionErrors();

        $created = RefRequiredElectiveGroup::query()
            ->where('name', 'Grup Pilihan Rekayasa Perangkat Lunak')
            ->firstOrFail();

        // Duplicate name must fail uniqueness validation.
        Livewire::test(ManageRequiredElectiveGroups::class)
            ->callAction(CreateAction::class, data: [
                'name' => 'Grup Pilihan Rekayasa Perangkat Lunak',
            ])
            ->assertHasActionErrors(['name' => 'unique']);

        // Search and edit via modal.
        $livewire
            ->searchTable('Rekayasa Perangkat Lunak')
            ->assertCanSeeTableRecords([$created])
            ->searchTable('')
            ->callTableAction(EditAction::class, $created, data: [
                'name' => 'Grup Pilihan Kecerdasan Buatan',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Grup Pilihan Kecerdasan Buatan', $created->fresh()->name);

        // Delete via modal.
        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_required_elective_groups', ['id' => $created->getKey()]);
        $this->assertSame($existingCourseGroupCount, RefCourseGroup::query()->count());
    }

    public function test_supporting_activity_type_banner_prefix_a_validation_and_system_row_protection(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $existingAcademicActivityCount = RefAcademicActivity::query()->count();
        $this->assertGreaterThan(0, $existingAcademicActivityCount);
        $this->assertNotSame(AcademicActivityResource::getModel(), SupportingActivityTypeResource::getModel());

        $this->actingAs($superAdmin)
            ->get(SupportingActivityTypeResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Jenis Kegiatan Pendukung')
            ->assertSee('Kode dengan awalan A hanya bisa ditambahkan oleh sistem')
            ->assertSee('Kode')
            ->assertSee('Nama Kegiatan Akademik')
            ->assertSee('Kuliah Kerja Nyata')
            ->assertSee('Pertukaran Pelajar (Kampus Berdampak)');

        $livewire = Livewire::test(ManageSupportingActivityTypes::class)->assertOk();

        // All 10 seeded A01-A10 system rows must hide both EditAction and DeleteAction and reject policy/model guards.
        $seededSystemRows = RefSupportingActivityType::query()
            ->whereIn('code', ['A01', 'A02', 'A03', 'A04', 'A05', 'A06', 'A07', 'A08', 'A09', 'A10'])
            ->orderBy('code')
            ->get();

        $this->assertCount(10, $seededSystemRows);

        foreach ($seededSystemRows as $systemRow) {
            $livewire
                ->assertTableActionHidden(EditAction::class, $systemRow)
                ->assertTableActionHidden(DeleteAction::class, $systemRow);

            $this->assertFalse($superAdmin->can('update', $systemRow));
            $this->assertFalse($superAdmin->can('delete', $systemRow));
        }

        $a01 = $seededSystemRows->firstWhere('code', 'A01');
        $this->assertNotNull($a01);
        $this->assertFalse($a01->delete());
        $this->assertDatabaseHas('ref_supporting_activity_types', ['id' => $a01->getKey()]);

        // Creating a record with leading uppercase 'A' or lowercase 'a' must fail validation.
        Livewire::test(ManageSupportingActivityTypes::class)
            ->callAction(CreateAction::class, data: [
                'code' => 'A11',
                'name' => 'Kegiatan Sistem Ilegal',
            ])
            ->assertHasActionErrors(['code']);

        Livewire::test(ManageSupportingActivityTypes::class)
            ->callAction(CreateAction::class, data: [
                'code' => 'a99',
                'name' => 'Kegiatan Sistem Huruf Kecil',
            ])
            ->assertHasActionErrors(['code']);

        $this->assertDatabaseMissing('ref_supporting_activity_types', ['code' => 'A11']);
        $this->assertDatabaseMissing('ref_supporting_activity_types', ['code' => 'A99']);
        $this->assertDatabaseMissing('ref_supporting_activity_types', ['code' => 'a99']);

        // Creating a custom non-A record succeeds and exposes EditAction & DeleteAction.
        $livewire->callAction(CreateAction::class, data: [
            'code' => 'b01',
            'name' => 'Kuliah Tamu Industri',
        ])->assertHasNoActionErrors();

        $custom = RefSupportingActivityType::query()->where('code', 'B01')->firstOrFail();
        $this->assertFalse($custom->is_system);

        $livewire
            ->searchTable('B01')
            ->assertCanSeeTableRecords([$custom])
            ->assertCanNotSeeTableRecords([$a01])
            ->searchTable('')
            ->assertTableActionVisible(EditAction::class, $custom)
            ->assertTableActionVisible(DeleteAction::class, $custom);

        // Editing a custom record to a prefix-A code is also blocked by validation.
        Livewire::test(ManageSupportingActivityTypes::class)
            ->callTableAction(EditAction::class, $custom, data: [
                'code' => 'a12',
                'name' => 'Kuliah Tamu Industri',
            ])
            ->assertHasTableActionErrors(['code']);

        // Valid edit succeeds.
        $livewire->callTableAction(EditAction::class, $custom, data: [
            'code' => 'B01',
            'name' => 'Kuliah Tamu dan Seminar Industri',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Kuliah Tamu dan Seminar Industri', $custom->fresh()->name);

        // Deleting a custom record succeeds.
        $livewire->callTableAction(DeleteAction::class, $custom)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_supporting_activity_types', ['id' => $custom->getKey()]);

        // A prefix-A record even with is_system = false must still hide Edit/Delete actions.
        $prefixOnlyRow = RefSupportingActivityType::query()->create([
            'code' => 'A98',
            'name' => 'Pengujian Prefix Sistem',
            'is_system' => false,
        ]);

        $livewire
            ->assertTableActionHidden(EditAction::class, $prefixOnlyRow)
            ->assertTableActionHidden(DeleteAction::class, $prefixOnlyRow);

        $this->assertFalse($superAdmin->can('update', $prefixOnlyRow));
        $this->assertFalse($superAdmin->can('delete', $prefixOnlyRow));
        $this->assertFalse($prefixOnlyRow->delete());

        // RefAcademicActivity (ms-kegiatan) remains completely untouched.
        $this->assertSame($existingAcademicActivityCount, RefAcademicActivity::query()->count());
    }

    public function test_english_locale_rendering_and_zero_php_directives_in_blade_views(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $superAdmin->update(['locale' => 'en']);

        $routesAndHeadings = [
            [CourseTypeResource::class, 'Course Types'],
            [CourseGroupResource::class, 'Course Groups'],
            [ScienceFieldResource::class, 'Science Fields'],
            [GradeComponentResource::class, 'Grade Components'],
            [ClassSectionResource::class, 'Class Sections'],
            [TimeSlotResource::class, 'Time Slots'],
            [AttendanceStatusResource::class, 'Attendance Statuses'],
            [MeetingTypeResource::class, 'Meeting Types'],
            [LectureGroupResource::class, 'Lecture Groups'],
            [RequiredElectiveGroupResource::class, 'Required Elective Groups'],
            [SupportingActivityTypeResource::class, 'Supporting Activity Types'],
        ];

        foreach ($routesAndHeadings as [$resourceClass, $expectedHeading]) {
            $this->actingAs($superAdmin->fresh())
                ->withSession(['locale' => 'en'])
                ->get($resourceClass::getUrl('index', panel: 'academic'))
                ->assertOk()
                ->assertSee($expectedHeading);
        }

        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get(SupportingActivityTypeResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Codes starting with A can only be added by the system');

        // Confirm zero @php directives exist anywhere in resources/views/.
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/@php\b/i',
                File::get($file->getPathname()),
                sprintf('Found forbidden @php directive in Blade view: %s', $file->getRelativePathname()),
            );
        }
    }

    private function authenticateAs(UserRole $role): User
    {
        $user = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $user->assignRole($role->value);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        return $user;
    }
}
