<?php

namespace Database\Seeders;

use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassEnrollment;
use App\Models\Academic\KmClassLecturer;
use App\Models\Academic\KmClassSchedule;
use App\Models\Academic\KmStudent;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCity;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefDistrict;
use App\Models\Reference\RefProvince;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\KampusBerdampakService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik > Kampus Berdampak:
 * - 3 synthetic inbound KmStudent records across 2026 Ganjil & 2025 Genap
 * - 2 synthetic KmClass records in 2026 Ganjil (1 locked, 1 unlocked) with Jadwal ke-1 & ke-2
 * - Assigned lecturers, student enrollments, grades, and recalculated KmStudentSemesterHistory rows
 */
class KampusBerdampakSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('km_students') || ! Schema::hasTable('km_classes')) {
            return;
        }

        $period2026Ganjil = AcademicPeriod::query()->where('code', '20261')->first()
            ?? AcademicPeriod::query()->where('is_active', true)->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        $period2025Genap = AcademicPeriod::query()->where('code', '20252')->first()
            ?? AcademicPeriod::query()->whereKeyNot($period2026Ganjil?->getKey())->orderByDesc('code')->first()
            ?? $period2026Ganjil;

        $programs = StudyProgram::query()->withoutUnitScope()->orderBy('id')->limit(2)->get();
        if (! $period2026Ganjil instanceof AcademicPeriod || $programs->isEmpty()) {
            return;
        }

        $primaryProdi = $programs->first();
        $secondaryProdi = $programs->last() ?? $primaryProdi;

        $province = Schema::hasTable('ref_provinces') ? RefProvince::query()->orderBy('code')->first() : null;
        $city = $province instanceof RefProvince && Schema::hasTable('ref_cities')
            ? RefCity::query()->where('ref_province_id', $province->getKey())->orderBy('code')->first()
            : null;
        $district = $city instanceof RefCity && Schema::hasTable('ref_districts')
            ? RefDistrict::query()->where('ref_city_id', $city->getKey())->orderBy('code')->first()
            : null;

        $provCode = $province?->code ?: '32';
        $provName = $province?->name ?: 'Jawa Barat';
        $cityCode = $city?->code ?: '3273';
        $cityName = $city?->name ?: 'Kota Bandung';
        $distCode = $district?->code ?: '327301';
        $distName = $district?->name ?: 'Coblong';

        $studentSpecs = [
            [
                'nim' => 'KM20260001',
                'entry_academic_period_id' => (int) $period2026Ganjil->getKey(),
                'name' => 'Raka Pratama Sintetis',
                'gender' => 'L',
                'birth_place' => 'Bandung',
                'birth_date' => '2004-05-12',
                'religion_code' => '1',
                'mother_name' => 'Siti Sintetis',
                'target_study_program_id' => (int) $primaryProdi->getKey(),
                'planned_graduation_period_id' => (int) $period2026Ganjil->getKey(),
                'origin_university_code' => 'PTM001',
                'origin_university_name' => 'Universitas Mitra Nusantara',
                'origin_study_program_code' => 'IF-01',
                'origin_study_program_name' => 'S1 Teknik Informatika',
                'origin_type' => KmStudent::ORIGIN_DOMESTIC,
                'nationality_code' => 'IDN',
                'nik' => '3273011205040001',
                'passport_number' => null,
                'nisn' => '0045120001',
                'province_code' => $provCode,
                'province_name' => $provName,
                'city_code' => $cityCode,
                'city_name' => $cityName,
                'district_code' => $distCode,
                'district_name' => $distName,
                'village' => 'Kelurahan Contoh Utara',
                'hamlet' => 'Dusun Melati',
                'address' => 'Jl. Pendidikan Sintetis No. 10',
                'phone' => '081200001001',
                'email' => 'raka.sintetis@mitra-nusantara.test',
                'is_email_verified' => true,
                'status' => KmStudent::STATUS_ACTIVE,
                'completion_period_id' => null,
                'completion_date' => null,
                'completion_sk_number' => null,
                'completion_sk_date' => null,
                'completion_notes' => null,
            ],
            [
                'nim' => 'KM20260002',
                'entry_academic_period_id' => (int) $period2026Ganjil->getKey(),
                'name' => 'Nadia Kusuma Sintetis',
                'gender' => 'P',
                'birth_place' => 'Yogyakarta',
                'birth_date' => '2004-09-21',
                'religion_code' => '1',
                'mother_name' => 'Dewi Sintetis',
                'target_study_program_id' => (int) $secondaryProdi->getKey(),
                'planned_graduation_period_id' => (int) $period2026Ganjil->getKey(),
                'origin_university_code' => 'PTM002',
                'origin_university_name' => 'Institut Teknologi Harmoni',
                'origin_study_program_code' => 'SI-02',
                'origin_study_program_name' => 'S1 Sistem Informasi',
                'origin_type' => KmStudent::ORIGIN_DOMESTIC,
                'nationality_code' => 'IDN',
                'nik' => '3471026109040002',
                'passport_number' => null,
                'nisn' => '0049210002',
                'province_code' => $provCode,
                'province_name' => $provName,
                'city_code' => $cityCode,
                'city_name' => $cityName,
                'district_code' => $distCode,
                'district_name' => $distName,
                'village' => 'Kelurahan Contoh Tengah',
                'hamlet' => 'Dusun Anggrek',
                'address' => 'Jl. Cendekia Sintetis No. 22',
                'phone' => '081200001002',
                'email' => 'nadia.sintetis@it-harmoni.test',
                'is_email_verified' => true,
                'status' => KmStudent::STATUS_ACTIVE,
                'completion_period_id' => null,
                'completion_date' => null,
                'completion_sk_number' => null,
                'completion_sk_date' => null,
                'completion_notes' => null,
            ],
            [
                'nim' => 'KM20250003',
                'entry_academic_period_id' => (int) $period2025Genap->getKey(),
                'name' => 'Daniel Tan Sintetis',
                'gender' => 'L',
                'birth_place' => 'Penang',
                'birth_date' => '2003-11-04',
                'religion_code' => '2',
                'mother_name' => 'Mei Ling Sintetis',
                'target_study_program_id' => (int) $primaryProdi->getKey(),
                'planned_graduation_period_id' => (int) $period2025Genap->getKey(),
                'origin_university_code' => 'PTL003',
                'origin_university_name' => 'Global Partner University',
                'origin_study_program_code' => 'CS-03',
                'origin_study_program_name' => 'B.Sc Computer Science',
                'origin_type' => KmStudent::ORIGIN_INTERNATIONAL,
                'nationality_code' => 'MYS',
                'nik' => '9903110400030001',
                'passport_number' => 'A99001122',
                'nisn' => '0031104003',
                'province_code' => $provCode,
                'province_name' => $provName,
                'city_code' => $cityCode,
                'city_name' => $cityName,
                'district_code' => $distCode,
                'district_name' => $distName,
                'village' => 'Kelurahan Contoh Selatan',
                'hamlet' => null,
                'address' => 'Jl. Internasional Sintetis No. 35',
                'phone' => '081200001003',
                'email' => 'daniel.sintetis@global-partner.test',
                'is_email_verified' => false,
                'status' => KmStudent::STATUS_COMPLETED,
                'completion_period_id' => (int) $period2025Genap->getKey(),
                'completion_date' => '2026-07-15',
                'completion_sk_number' => 'SK-KM/2026/001',
                'completion_sk_date' => '2026-07-20',
                'completion_notes' => 'Menyelesaikan program pertukaran Kampus Berdampak dengan baik.',
            ],
        ];

        $service = app(KampusBerdampakService::class);
        $students = [];

        foreach ($studentSpecs as $spec) {
            $students[] = KmStudent::query()
                ->withoutUnitScope()
                ->updateOrCreate(
                    [
                        'nim' => $spec['nim'],
                        'entry_academic_period_id' => $spec['entry_academic_period_id'],
                    ],
                    $spec,
                );
        }

        // Ensure at least 2 courses exist for KmClass seeding
        $courses = Course::query()->withoutUnitScope()->orderBy('id')->limit(2)->get();
        if ($courses->isEmpty()) {
            return;
        }

        $course1 = $courses->first();
        $course2 = $courses->count() > 1 ? $courses->get(1) : $course1;

        $rooms = Schema::hasTable('ref_classrooms')
            ? RefClassroom::query()->orderBy('id')->limit(2)->get()
            : collect();
        $room1 = $rooms->first();
        $room2 = $rooms->count() > 1 ? $rooms->get(1) : $room1;

        $employees = Schema::hasTable('academic_lecturers')
            ? Employee::query()->withoutUnitScope()->orderBy('id')->limit(2)->get()
            : collect();
        $lecturer1 = $employees->first();
        $lecturer2 = $employees->count() > 1 ? $employees->get(1) : $lecturer1;

        $adminUser = User::query()->where('username', 'superadmin')->first() ?? User::query()->orderBy('id')->first();

        // Class 1: Unlocked (2026 Ganjil)
        $class1 = KmClass::query()
            ->withoutUnitScope()
            ->updateOrCreate(
                [
                    'ref_academic_period_id' => (int) $period2026Ganjil->getKey(),
                    'course_id' => (int) $course1->getKey(),
                    'name' => 'KM-A',
                ],
                [
                    'study_program_id' => (int) ($course1->study_program_id ?: $primaryProdi->getKey()),
                    'curriculum_year' => (string) ($course1->curriculum_year ?: '2026'),
                    'capacity' => 30,
                    'meeting_count' => 16,
                    'registration_close_date' => '2026-09-01',
                    'start_date' => '2026-09-14',
                    'end_date' => '2027-01-15',
                    'is_grades_locked' => false,
                    'grades_locked_at' => null,
                    'grades_locked_by' => null,
                ],
            );

        // Class 2: Locked (2026 Ganjil)
        $class2 = KmClass::query()
            ->withoutUnitScope()
            ->updateOrCreate(
                [
                    'ref_academic_period_id' => (int) $period2026Ganjil->getKey(),
                    'course_id' => (int) $course2->getKey(),
                    'name' => 'KM-B',
                ],
                [
                    'study_program_id' => (int) ($course2->study_program_id ?: $secondaryProdi->getKey()),
                    'curriculum_year' => (string) ($course2->curriculum_year ?: '2026'),
                    'capacity' => 25,
                    'meeting_count' => 16,
                    'registration_close_date' => '2026-09-01',
                    'start_date' => '2026-09-14',
                    'end_date' => '2027-01-15',
                    'is_grades_locked' => true,
                    'grades_locked_at' => now(),
                    'grades_locked_by' => $adminUser?->getKey(),
                ],
            );

        // Schedule slots 1 & 2 for both classes
        $scheduleFixtures = [
            [$class1, 1, 1, '08:00', '10:30', KmClassSchedule::MEETING_KULIAH, KmClassSchedule::METHOD_OFFLINE, $room1],
            [$class1, 2, 3, '13:00', '14:40', KmClassSchedule::MEETING_PRAKTIKUM, KmClassSchedule::METHOD_HYBRID, $room2],
            [$class2, 1, 2, '09:00', '11:30', KmClassSchedule::MEETING_KULIAH, KmClassSchedule::METHOD_ONLINE, $room2],
            [$class2, 2, 4, '14:00', '15:40', KmClassSchedule::MEETING_SEMINAR, KmClassSchedule::METHOD_OFFLINE, $room1],
        ];

        foreach ($scheduleFixtures as [$cls, $slot, $day, $start, $end, $type, $method, $room]) {
            KmClassSchedule::query()->updateOrCreate(
                [
                    'km_class_id' => (int) $cls->getKey(),
                    'slot_number' => $slot,
                ],
                [
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'meeting_type' => $type,
                    'learning_method' => $method,
                    'room_id' => $room instanceof RefClassroom ? (int) $room->getKey() : null,
                    'room_name' => $room instanceof RefClassroom ? (string) $room->name : 'Ruang KM-0'.$slot,
                ],
            );
        }

        // Assign lecturers
        if ($lecturer1 instanceof Employee) {
            KmClassLecturer::query()->updateOrCreate(
                ['km_class_id' => (int) $class1->getKey(), 'employee_id' => (int) $lecturer1->getKey()],
                ['is_coordinator' => true],
            );
        }

        if ($lecturer2 instanceof Employee) {
            KmClassLecturer::query()->updateOrCreate(
                ['km_class_id' => (int) $class2->getKey(), 'employee_id' => (int) $lecturer2->getKey()],
                ['is_coordinator' => true],
            );
        }

        // Enroll students with realistic grades across both classes
        $enrollmentSpecs = [
            [$class1, $students[0], 86.50],
            [$class1, $students[1], 74.00],
            [$class2, $students[0], 91.00],
            [$class2, $students[1], 68.50],
            [$class2, $students[2], 82.00],
        ];

        foreach ($enrollmentSpecs as [$cls, $stu, $score]) {
            $resolved = $service->resolveGradeForScore($score, $cls);

            KmClassEnrollment::query()->updateOrCreate(
                [
                    'km_class_id' => (int) $cls->getKey(),
                    'km_student_id' => (int) $stu->getKey(),
                ],
                [
                    'numeric_score' => $score,
                    'letter_grade' => $resolved['letter_grade'],
                    'grade_point' => $resolved['grade_point'],
                    'is_passed' => $resolved['is_passed'],
                ],
            );
        }

        foreach ($students as $student) {
            $service->recalculateStudentSemesterHistory($student, (int) $student->entry_academic_period_id);
            $service->recalculateStudentSemesterHistory($student, (int) $period2026Ganjil->getKey());
        }
    }
}
