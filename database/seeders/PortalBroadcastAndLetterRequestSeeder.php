<?php

namespace Database\Seeders;

use App\Models\Academic\LetterRequest;
use App\Models\Academic\LetterTemplate;
use App\Models\Academic\Student;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\UniversityProfileSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SIM Akademik Portal > Broadcast (intentionally empty by default
 * to reflect the initial empty list state) and Portal > Pengajuan Surat (5 sanitized
 * representative correspondence requests: 4 validated processing + 1 unvalidated processing).
 */
class PortalBroadcastAndLetterRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedBroadcasts();
        $this->seedLetterRequests();
    }

    /**
     * Keep broadcasts table empty by default so Portal > Broadcast displays the clean empty state.
     */
    private function seedBroadcasts(): void
    {
        // Intentionally left empty on initial seed.
    }

    /**
     * Upsert 5 sanitized student letter requests linked dynamically to seeded academic periods,
     * study program / faculty units, active letter templates, and seeded dummy students when present.
     */
    private function seedLetterRequests(): void
    {
        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', 'like', '%2026 Ganjil%')
            ->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $fkipFaculty = Faculty::query()
            ->where(static function (Builder $query): void {
                $query->where('code', 'FKIP')
                    ->orWhere('name', 'like', '%Fakultas Keguruan%');
            })
            ->orderBy('id')
            ->first()
            ?? Faculty::query()->orderBy('id')->first();

        $pgsdProgram = StudyProgram::query()
            ->withoutUnitScope()
            ->where(static function (Builder $query): void {
                $query->where('name', 'like', '%Pendidikan Guru Sekolah Dasar%')
                    ->orWhere('short_name', 'PGSD');
            })
            ->orderBy('id')
            ->first()
            ?? ($fkipFaculty instanceof Faculty
                ? StudyProgram::query()->withoutUnitScope()->where('faculty_id', $fkipFaculty->getKey())->orderBy('id')->first()
                : null)
            ?? StudyProgram::query()->withoutUnitScope()->orderBy('id')->first();

        $university = app(UniversityProfileSyncService::class)->resolveOrCreateProfile();

        if ($pgsdProgram instanceof StudyProgram) {
            $unitType = LetterRequest::UNIT_TYPE_STUDY_PROGRAM;
            $unitId = (int) $pgsdProgram->getKey();
        } elseif ($fkipFaculty instanceof Faculty) {
            $unitType = LetterRequest::UNIT_TYPE_FACULTY;
            $unitId = (int) $fkipFaculty->getKey();
        } elseif ($university instanceof UniversityProfile) {
            $unitType = LetterRequest::UNIT_TYPE_UNIVERSITY;
            $unitId = (int) $university->getKey();
        } else {
            return;
        }

        $template = null;
        if ($fkipFaculty instanceof Faculty) {
            $template = LetterTemplate::query()
                ->where('is_active', true)
                ->where('page_file', LetterTemplate::PAGE_ACTIVE_STUDENT_LETTER)
                ->where('unit_type', LetterTemplate::UNIT_TYPE_FACULTY)
                ->where('unit_id', (int) $fkipFaculty->getKey())
                ->orderBy('id')
                ->first();
        }

        if (! $template instanceof LetterTemplate) {
            $template = LetterTemplate::query()
                ->where('is_active', true)
                ->where('page_file', LetterTemplate::PAGE_ACTIVE_STUDENT_LETTER)
                ->orderBy('id')
                ->first();
        }

        $validator = User::query()->orderBy('id')->first();
        $validatorId = $validator instanceof User ? (int) $validator->getKey() : null;

        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->values();

        $rows = [
            [
                'code' => 'M0123101',
                'name' => 'Mahasiswa Demo A',
                'submitted_at' => '2026-12-04 11:19:12',
                'letter_number' => '035/UNU-Kalbar/FKIP/SKT/XII/2026',
                'applicant_notes' => 'untuk mengaktifkan bpjs',
                'is_validated' => true,
            ],
            [
                'code' => 'M0123102',
                'name' => 'Mahasiswa Demo B',
                'submitted_at' => '2026-12-02 16:56:01',
                'letter_number' => null,
                'applicant_notes' => 'Surat keterangan aktif mahasiswa untuk reaktivasi BPJS',
                'is_validated' => false,
            ],
            [
                'code' => 'M0123103',
                'name' => 'Mahasiswa Demo C',
                'submitted_at' => '2026-12-01 14:10:29',
                'letter_number' => '033/UNU-Kalbar/FKIP/SKT/XI/2026',
                'applicant_notes' => 'Buat surat perpanjangan BPJS',
                'is_validated' => true,
            ],
            [
                'code' => 'M0123104',
                'name' => 'Mahasiswa Demo D',
                'submitted_at' => '2026-11-26 10:50:16',
                'letter_number' => '032/UNU-Kalbar/FKIP/SKT/XI/2026',
                'applicant_notes' => null,
                'is_validated' => true,
            ],
            [
                'code' => 'M0123105',
                'name' => 'Mahasiswa Demo E',
                'submitted_at' => '2026-11-24 11:47:18',
                'letter_number' => '031/UNU-Kalbar/FKIP/SKT/XI/2026',
                'applicant_notes' => null,
                'is_validated' => true,
            ],
        ];

        LetterRequest::withoutEvents(static function () use ($rows, $students, $period, $template, $unitType, $unitId, $validatorId): void {
            foreach ($rows as $index => $row) {
                $linkedStudent = $students->get($index);
                $studentId = $linkedStudent instanceof Student ? (int) $linkedStudent->getKey() : null;
                $applicantCode = $linkedStudent instanceof Student && filled($linkedStudent->nim)
                    ? (string) $linkedStudent->nim
                    : $row['code'];
                $applicantName = $linkedStudent instanceof Student && filled($linkedStudent->full_name)
                    ? (string) $linkedStudent->full_name
                    : $row['name'];

                LetterRequest::query()->updateOrCreate(
                    [
                        'applicant_code' => $applicantCode,
                        'submitted_at' => $row['submitted_at'],
                    ],
                    [
                        'ref_academic_period_id' => (int) $period->getKey(),
                        'letter_template_id' => $template instanceof LetterTemplate ? (int) $template->getKey() : null,
                        'letter_type' => LetterTemplate::PAGE_ACTIVE_STUDENT_LETTER,
                        'applicant_role' => LetterRequest::ROLE_STUDENT,
                        'student_id' => $studentId,
                        'employee_id' => null,
                        'applicant_name' => $applicantName,
                        'unit_type' => $unitType,
                        'unit_id' => $unitId,
                        'estimated_completion' => null,
                        'letter_number' => $row['letter_number'],
                        'is_validated' => $row['is_validated'],
                        'validated_at' => $row['is_validated'] ? $row['submitted_at'] : null,
                        'validated_by' => $row['is_validated'] ? $validatorId : null,
                        'status' => LetterRequest::STATUS_PROCESSING,
                        'completed_at' => null,
                        'applicant_notes' => $row['applicant_notes'],
                        'admin_notes' => null,
                        'attachment_path' => null,
                        'attachment_original_filename' => null,
                    ],
                );
            }
        });
    }
}
