<?php

namespace Tests\Unit\Feeder;

use App\Enums\CourseType;
use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\SemesterType;
use App\Enums\StudentActivityStatus;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\CurriculumCourse;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Services\Feeder\Mappers\ClassLecturerMapper;
use App\Services\Feeder\Mappers\CourseClassMapper;
use App\Services\Feeder\Mappers\CourseMapper;
use App\Services\Feeder\Mappers\CurriculumCourseMapper;
use App\Services\Feeder\Mappers\CurriculumMapper;
use App\Services\Feeder\Mappers\ReferenceMapper;
use App\Services\Feeder\Mappers\StudentActivityMapper;
use App\Services\Feeder\Mappers\StudentBiodataMapper;
use App\Services\Feeder\Mappers\StudentRegistrationMapper;
use App\Services\Feeder\Mappers\StudyPlanItemMapper;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FeederMappersTest extends TestCase
{
    public function test_student_biodata_and_registration_mappers_output_exact_pddikti_keys_and_types(): void
    {
        $religion = new Religion(['feeder_code' => '1', 'name' => 'Islam']);
        $registrationType = new RegistrationType(['feeder_code' => '1', 'name' => 'Peserta didik baru']);
        $studyProgram = new StudyProgram(['feeder_id' => '11111111-1111-1111-1111-111111111111', 'code' => 'IF', 'name' => 'Informatics']);
        $period = new AcademicPeriod([
            'code' => '20261',
            'feeder_id' => '20261',
            'start_date' => Carbon::parse('2026-09-01'),
        ]);
        $district = new Region(['feeder_region_id' => '010101', 'name' => 'Gambir', 'level' => RegionLevel::District]);

        $student = new Student([
            'nim' => '2026010001',
            'full_name' => 'Aulia Rahman',
            'national_id_number' => '3201010101010001',
            'national_student_id' => '0012345678',
            'gender' => Gender::Female,
            'birth_place' => 'Bandung',
            'birth_date' => Carbon::parse('2007-05-15'),
            'mother_name' => 'Siti Aminah',
            'phone' => '081234567890',
            'email' => 'aulia@student.test',
            'feeder_region_id' => '010101',
            'village' => 'Cideng',
            'rt' => '001',
            'rw' => '002',
            'street_address' => 'Jl. Merdeka No. 10',
            'postal_code' => '10150',
            'feeder_financing_code' => '3',
            'feeder_id' => '22222222-2222-2222-2222-222222222222',
        ]);
        $student->setRelation('religion', $religion);
        $student->setRelation('registrationType', $registrationType);
        $student->setRelation('studyProgram', $studyProgram);
        $student->setRelation('entryPeriod', $period);
        $student->setRelation('districtRegion', $district);

        $biodata = (new StudentBiodataMapper())->toFeederPayload($student);

        $this->assertSame('Aulia Rahman', $biodata['nama_mahasiswa']);
        $this->assertSame('P', $biodata['jenis_kelamin']);
        $this->assertSame('2007-05-15', $biodata['tanggal_lahir']);
        $this->assertSame(1, $biodata['id_agama']);
        $this->assertSame('3201010101010001', $biodata['nik']);
        $this->assertSame('010101', $biodata['id_wilayah']);
        $this->assertSame('Siti Aminah', $biodata['nama_ibu_kandung']);
        $this->assertSame('ID', $biodata['kewarganegaraan']);

        $registration = (new StudentRegistrationMapper())->toFeederPayload($student, '3', 0.0);

        $this->assertSame('22222222-2222-2222-2222-222222222222', $registration['id_mahasiswa']);
        $this->assertSame('2026010001', $registration['nim']);
        $this->assertSame('1', $registration['id_jenis_daftar']);
        $this->assertSame('20261', $registration['id_periode_masuk']);
        $this->assertSame('2026-09-01', $registration['tanggal_daftar']);
        $this->assertSame('11111111-1111-1111-1111-111111111111', $registration['id_prodi']);
        $this->assertSame('3', $registration['id_pembiayaan']);
        $this->assertSame(0.0, $registration['biaya_masuk']);
    }

    public function test_academic_curriculum_course_class_lecturer_krs_grade_and_akm_mappers_output_exact_keys(): void
    {
        $studyProgram = new StudyProgram(['feeder_id' => '11111111-1111-1111-1111-111111111111']);
        $period = new AcademicPeriod([
            'code' => '20261',
            'feeder_id' => '20261',
            'start_date' => Carbon::parse('2026-09-01'),
            'end_date' => Carbon::parse('2027-01-31'),
        ]);

        $curriculum = new Curriculum([
            'name' => 'Kurikulum IF 2026',
            'total_credits_required' => 144,
            'mandatory_credits' => 120,
            'elective_credits' => 24,
            'feeder_id' => '33333333-3333-3333-3333-333333333333',
        ]);
        $curriculum->setRelation('studyProgram', $studyProgram);
        $curriculum->setRelation('academicPeriod', $period);

        $curriculumPayload = (new CurriculumMapper())->toFeederPayload($curriculum);
        $this->assertSame('Kurikulum IF 2026', $curriculumPayload['nama_kurikulum']);
        $this->assertSame('11111111-1111-1111-1111-111111111111', $curriculumPayload['id_prodi']);
        $this->assertSame('20261', $curriculumPayload['id_semester']);
        $this->assertSame(144, $curriculumPayload['jumlah_sks_lulus']);
        $this->assertSame(120, $curriculumPayload['jumlah_sks_wajib']);
        $this->assertSame(24, $curriculumPayload['jumlah_sks_pilihan']);

        $course = new Course([
            'code' => 'IF101',
            'name' => 'Algorithms',
            'theory_credits' => 2,
            'practice_credits' => 1,
            'total_credits' => 3,
            'course_type' => CourseType::Mandatory,
            'feeder_id' => '44444444-4444-4444-4444-444444444444',
        ]);
        $course->setRelation('studyProgram', $studyProgram);

        $coursePayload = (new CourseMapper())->toFeederPayload($course);
        $this->assertSame('IF101', $coursePayload['kode_mata_kuliah']);
        $this->assertSame('Algorithms', $coursePayload['nama_mata_kuliah']);
        $this->assertSame('A', $coursePayload['id_jenis_mata_kuliah']);
        $this->assertSame(3.0, $coursePayload['sks_mata_kuliah']);
        $this->assertSame(2.0, $coursePayload['sks_tatap_muka']);
        $this->assertSame(1.0, $coursePayload['sks_praktek']);

        $curriculumCourse = new CurriculumCourse(['semester_number' => 1, 'is_mandatory' => true]);
        $curriculumCourse->setRelation('curriculum', $curriculum);
        $curriculumCourse->setRelation('course', $course);

        $ccPayload = (new CurriculumCourseMapper())->toFeederPayload($curriculumCourse);
        $this->assertSame('33333333-3333-3333-3333-333333333333', $ccPayload['id_kurikulum']);
        $this->assertSame('44444444-4444-4444-4444-444444444444', $ccPayload['id_matkul']);
        $this->assertSame(1, $ccPayload['semester']);
        $this->assertSame('1', $ccPayload['apakah_wajib']);

        $courseClass = new CourseClass([
            'name' => 'IF101-A',
            'feeder_id' => '55555555-5555-5555-5555-555555555555',
        ]);
        $courseClass->setRelation('studyProgram', $studyProgram);
        $courseClass->setRelation('academicPeriod', $period);
        $courseClass->setRelation('course', $course);

        $classPayload = (new CourseClassMapper())->toFeederPayload($courseClass);
        $this->assertSame('IF101-A', $classPayload['nama_kelas_kuliah']);
        $this->assertSame('44444444-4444-4444-4444-444444444444', $classPayload['id_matkul']);
        $this->assertSame('20261', $classPayload['id_semester']);

        $lecturer = new Lecturer(['feeder_assignment_id' => '66666666-6666-6666-6666-666666666666']);
        $classLecturer = new ClassLecturer([
            'credit_allocation' => 3.00,
            'planned_meetings' => 16,
            'actual_meetings' => 14,
        ]);
        $classLecturer->setRelation('courseClass', $courseClass);
        $classLecturer->setRelation('lecturer', $lecturer);

        $lecturerPayload = (new ClassLecturerMapper())->toFeederPayload($classLecturer);
        $this->assertSame('66666666-6666-6666-6666-666666666666', $lecturerPayload['id_registrasi_dosen']);
        $this->assertSame('55555555-5555-5555-5555-555555555555', $lecturerPayload['id_kelas_kuliah']);
        $this->assertSame(3.0, $lecturerPayload['sks_substansi_total']);
        $this->assertSame(16, $lecturerPayload['rencana_minggu_pertemuan']);
        $this->assertSame(14, $lecturerPayload['realisasi_minggu_pertemuan']);

        $student = new Student(['feeder_registration_id' => '77777777-7777-7777-7777-777777777777']);
        $studyPlan = new StudyPlan();
        $studyPlan->setRelation('student', $student);
        $item = new StudyPlanItem([
            'numeric_score' => 88.50,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
        ]);
        $item->setRelation('studyPlan', $studyPlan);
        $item->setRelation('courseClass', $courseClass);

        $itemMapper = new StudyPlanItemMapper();
        $enrollmentPayload = $itemMapper->toEnrollmentPayload($item);
        $gradeKey = $itemMapper->toGradeKey($item);
        $gradePayload = $itemMapper->toGradePayload($item);

        $this->assertSame('55555555-5555-5555-5555-555555555555', $enrollmentPayload['id_kelas_kuliah']);
        $this->assertSame('77777777-7777-7777-7777-777777777777', $enrollmentPayload['id_registrasi_mahasiswa']);
        $this->assertSame($enrollmentPayload, $gradeKey);
        $this->assertSame(88.5, $gradePayload['nilai_angka']);
        $this->assertSame(4.0, $gradePayload['nilai_indeks']);
        $this->assertSame('A', $gradePayload['nilai_huruf']);

        $activity = new StudentActivity([
            'status' => StudentActivityStatus::Active,
            'semester_credits' => 20,
            'total_credits' => 40,
            'semester_gpa' => 3.75,
            'cumulative_gpa' => 3.68,
            'tuition_fee' => 4500000.00,
            'feeder_financing_code' => '1',
        ]);
        $activity->setRelation('student', $student);
        $activity->setRelation('academicPeriod', $period);

        $akmPayload = (new StudentActivityMapper())->toFeederPayload($activity);
        $this->assertSame('77777777-7777-7777-7777-777777777777', $akmPayload['id_registrasi_mahasiswa']);
        $this->assertSame('20261', $akmPayload['id_semester']);
        $this->assertSame('A', $akmPayload['id_status_mahasiswa']);
        $this->assertSame(3.75, $akmPayload['ips']);
        $this->assertSame(3.68, $akmPayload['ipk']);
        $this->assertSame(20, $akmPayload['sks_semester']);
        $this->assertSame(40, $akmPayload['total_sks']);
        $this->assertSame(4500000.0, $akmPayload['biaya_kuliah_smt']);
        $this->assertSame('1', $akmPayload['id_pembiayaan']);
    }

    public function test_reference_mapper_normalizes_inbound_feeder_rows(): void
    {
        $mapper = new ReferenceMapper();

        $region = $mapper->fromRegionRow([
            'id_wilayah' => '010101  ',
            'id_induk_wilayah' => '010100  ',
            'nama_wilayah' => 'Kec. Gambir',
            'id_level_wilayah' => '3',
        ]);
        $this->assertSame('010101', $region['feeder_region_id']);
        $this->assertSame('010100', $region['parent_feeder_region_id']);
        $this->assertSame(RegionLevel::District, $region['level']);

        $period = $mapper->fromAcademicPeriodRow([
            'id_semester' => '20262',
            'nama_semester' => '2026/2027 Genap',
            'id_tahun_ajaran' => '2026',
            'semester' => '2',
            'tanggal_mulai' => '2027-02-01',
            'tanggal_selesai' => '2027-07-31',
        ]);
        $this->assertSame('20262', $period['code']);
        $this->assertSame('2026/2027', $period['academic_year']);
        $this->assertSame(SemesterType::Even, $period['semester_type']);
    }
}
