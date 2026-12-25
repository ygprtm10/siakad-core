<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Reports\TransferStudentsReportPage;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Business & report service powering SIM Akademik:
 * - Perkuliahan > Administrasi > Transfer Mahasiswa (set-transfermhs)
 * - Laporan > Mahasiswa > Mahasiswa Transfer (repp-daftarmhstransfer / rep-daftarmhstransfer)
 */
class TransferStudentService
{
    public const TYPE_EXTERNAL_TRANSFER = 'external_transfer';

    public const TYPE_LEVEL_TRANSFER = 'level_transfer';

    public const TYPE_CROSS_TRACK = 'cross_track';

    public const TYPE_INTERNAL_TRANSFER = 'internal_transfer';

    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
        public readonly AcademicClassReportService $classReportService,
        public readonly StudentTranscriptAndKhsService $transcriptService,
    ) {}

    /**
     * Canonical transfer types (Jenis Pindahan).
     *
     * @return array<string, string>
     */
    public static function transferTypeOptions(): array
    {
        return [
            self::TYPE_EXTERNAL_TRANSFER => __('academic.administrasi.transfer_student.transfer_types.external_transfer'),
            self::TYPE_LEVEL_TRANSFER => __('academic.administrasi.transfer_student.transfer_types.level_transfer'),
            self::TYPE_CROSS_TRACK => __('academic.administrasi.transfer_student.transfer_types.cross_track'),
            self::TYPE_INTERNAL_TRANSFER => __('academic.administrasi.transfer_student.transfer_types.internal_transfer'),
        ];
    }

    /**
     * Registration type options for Laporan Daftar Mahasiswa Pindahan (Jenis Pendaftaran).
     *
     * @return array<string, string>
     */
    public static function registrationTypeOptions(): array
    {
        return array_merge(
            [
                'new' => __('academic.administrasi.transfer_student.registration_types.new'),
            ],
            self::transferTypeOptions(),
        );
    }

    /**
     * Resolve localized label for a transfer_type slug.
     */
    public static function transferTypeLabel(?string $type): string
    {
        if (blank($type)) {
            return __('academic.administrasi.transfer_student.registration_types.new');
        }

        $options = self::transferTypeOptions();

        return $options[(string) $type] ?? (string) $type;
    }

    /**
     * Searchable student options for the Pindah / Mutasi Mahasiswa modal.
     *
     * @return array<int, string>
     */
    public function getTransferableStudentOptions(): array
    {
        return Student::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->orderBy('nim')
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf(
                    '%s - %s (%s)',
                    (string) $student->nim,
                    (string) $student->full_name,
                    (string) ($student->studyProgram?->formatted_name ?? '-'),
                ),
            ])
            ->all();
    }

    /**
     * Active study program options for target program selection.
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        return StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                (int) $program->getKey() => $program->formatted_name,
            ])
            ->all();
    }

    /**
     * Synchronize a single student's recognized_transfer_credits from passed student_grade_conversions.
     */
    public function syncStudentConversionCredits(Student $student): int
    {
        if (! Schema::hasTable('student_grade_conversions')) {
            return 0;
        }

        $recognized = (int) StudentGradeConversion::query()
            ->where('student_id', $student->getKey())
            ->where('is_passed', true)
            ->sum('target_credits');

        $updates = ['recognized_transfer_credits' => $recognized];
        if ((int) $student->total_credits < $recognized) {
            $updates['total_credits'] = $recognized;
        }

        $student->forceFill($updates)->save();

        return $recognized;
    }

    /**
     * Recalculate recognized_transfer_credits for all transfer students (or specified student IDs)
     * inside a single DB transaction and refresh transcript totals where relevant.
     *
     * @param  list<int>|null  $studentIds
     * @return array{updated: int, total_credits: int}
     */
    public function recalculateTransferCredits(?array $studentIds = null): array
    {
        return DB::transaction(function () use ($studentIds): array {
            $query = Student::query()
                ->withoutUnitScope()
                ->whereNotNull('transfer_type')
                ->lockForUpdate();

            if ($studentIds !== null && $studentIds !== []) {
                $query->whereIn('id', $studentIds);
            }

            $students = $query->get();
            $updated = 0;
            $totalCredits = 0;

            foreach ($students as $student) {
                $recognized = $this->syncStudentConversionCredits($student);
                $totalCredits += $recognized;

                if ($student->enrollments()->exists()) {
                    $this->transcriptService->recalculateStudentTranscript($student);
                    $student->refresh();
                    if ((int) $student->total_credits < $recognized) {
                        $student->forceFill(['total_credits' => $recognized])->save();
                    }
                }

                $updated++;
            }

            return [
                'updated' => $updated,
                'total_credits' => $totalCredits,
            ];
        });
    }

    /**
     * Execute internal study program transfer (Pindah / Mutasi Mahasiswa) inside a DB transaction.
     *
     * @throws ValidationException
     */
    public function transferStudyProgram(int $studentId, int $newStudyProgramId, string $newNim): Student
    {
        $trimmedNim = trim($newNim);

        $student = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'semesterStatuses.academicPeriod'])
            ->find($studentId);

        if (! $student instanceof Student) {
            throw ValidationException::withMessages([
                'student_id' => __('academic.administrasi.transfer_student.validation.student_not_found'),
            ]);
        }

        $targetProgram = StudyProgram::query()->withoutUnitScope()->find($newStudyProgramId);

        if (! $targetProgram instanceof StudyProgram) {
            throw ValidationException::withMessages([
                'new_study_program_id' => __('academic.administrasi.transfer_student.validation.program_not_found'),
            ]);
        }

        if ((int) $student->study_program_id === $newStudyProgramId) {
            throw ValidationException::withMessages([
                'new_study_program_id' => __('academic.administrasi.transfer_student.validation.same_study_program'),
            ]);
        }

        if ($trimmedNim === '') {
            throw ValidationException::withMessages([
                'new_nim' => __('academic.administrasi.transfer_student.validation.nim_required'),
            ]);
        }

        $nimExists = Student::query()
            ->withoutUnitScope()
            ->where('nim', $trimmedNim)
            ->whereKeyNot($student->getKey())
            ->exists();

        if ($nimExists) {
            throw ValidationException::withMessages([
                'new_nim' => __('academic.administrasi.transfer_student.validation.nim_taken', ['nim' => $trimmedNim]),
            ]);
        }

        return DB::transaction(function () use ($student, $newStudyProgramId, $trimmedNim): Student {
            $universityName = $this->resolveInstitutionName();
            $latestAkm = $student->resolveLatestSemesterStatus();
            $originIpk = $latestAkm !== null && (float) $latestAkm->ipk > 0
                ? (float) $latestAkm->ipk
                : (float) ($student->gpa ?? 0.00);

            $student->forceFill([
                'origin_nim' => (string) $student->nim,
                'origin_study_program' => (string) ($student->studyProgram?->formatted_name ?: $student->studyProgram?->name ?: '-'),
                'origin_university' => $universityName,
                'previous_study_program_id' => (int) $student->study_program_id,
                'origin_ipk' => round($originIpk, 2),
                'study_program_id' => $newStudyProgramId,
                'ref_study_program_id' => $newStudyProgramId,
                'nim' => $trimmedNim,
                'transfer_type' => self::TYPE_INTERNAL_TRANSFER,
                'transfer_status' => __('academic.administrasi.transfer_student.transfer_types.internal_transfer'),
                'transferred_at' => now(),
            ])->save();

            return $student->fresh(['studyProgram', 'previousStudyProgram']);
        });
    }

    /**
     * Build view-ready payload for Laporan > Mahasiswa > Mahasiswa Transfer (/academic/rep-daftarmhstransfer).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildTransferReportData(array $filters): array
    {
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->semesterStatusService->resolveDefaultUnitKey();
        $entryYear = filled($filters['entry_year'] ?? null) ? trim((string) $filters['entry_year']) : null;
        $registrationType = filled($filters['registration_type'] ?? null) ? trim((string) $filters['registration_type']) : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);

        $query = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'entryPeriod'])
            ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
            ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
            ->when(filled($entryYear), static function (Builder $q) use ($entryYear): void {
                $yearInt = (int) $entryYear;
                $q->where(static function (Builder $inner) use ($entryYear, $yearInt): void {
                    $inner->where('cohort_year', $yearInt)
                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                });
            });

        if ($registrationType === 'new') {
            $query->whereNull('transfer_type');
        } elseif ($registrationType !== null && array_key_exists($registrationType, self::transferTypeOptions())) {
            $query->where('transfer_type', $registrationType);
        } elseif ($registrationType === 'all_transfers') {
            $query->whereNotNull('transfer_type');
        }

        $students = $query->orderBy('nim')->get();

        $rows = [];
        $excelRows = [];
        $no = 1;

        foreach ($students as $student) {
            $entryPeriodLabel = (string) ($student->entryPeriod?->name ?: $student->entry_period_code ?: $student->getCohortYear());
            $degreeLevel = (string) ($student->studyProgram?->degree_level ?? '-');
            $studyProgramName = (string) ($student->studyProgram?->name ?? '-');
            $typeLabel = self::transferTypeLabel($student->transfer_type);
            $originUniversity = filled($student->origin_university) ? (string) $student->origin_university : '-';
            $originProdi = filled($student->origin_study_program) ? (string) $student->origin_study_program : '-';
            $originIpk = $student->origin_ipk !== null
                ? number_format((float) $student->origin_ipk, 2, ',', '.')
                : '-';
            $recognizedCredits = (int) ($student->recognized_transfer_credits ?? 0);

            $rows[] = [
                'no' => $no,
                'nim' => (string) $student->nim,
                'name' => (string) $student->full_name,
                'entry_period' => $entryPeriodLabel,
                'degree_level' => $degreeLevel,
                'study_program' => $studyProgramName,
                'transfer_type' => $typeLabel,
                'origin_university' => $originUniversity,
                'origin_study_program' => $originProdi,
                'origin_ipk' => $originIpk,
                'recognized_credits' => $recognizedCredits,
            ];

            $excelRows[] = [
                (string) $no,
                (string) $student->nim,
                (string) $student->full_name,
                $entryPeriodLabel,
                $degreeLevel,
                $studyProgramName,
                $typeLabel,
                $originUniversity,
                $originProdi,
                $originIpk,
                (string) $recognizedCredits,
            ];

            $no++;
        }

        $regOptions = self::registrationTypeOptions();
        $regTypeLabel = match (true) {
            $registrationType === null || $registrationType === '' => __('academic.reports.common.placeholders.all'),
            $registrationType === 'all_transfers' => __('academic.administrasi.transfer_student.filters.all_transfer_types'),
            default => $regOptions[$registrationType] ?? $registrationType,
        };

        return [
            'title' => __('academic.reports.transfer_students.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => TransferStudentsReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'unit' => $this->semesterStatusService->resolveUnitLabel($unitKey),
                'entry_year' => $entryYear ?: __('academic.reports.common.placeholders.all'),
                'registration_type' => $regTypeLabel,
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('academic.reports.admin_reports.columns.no'),
                __('academic.administrasi.transfer_student.columns.nim'),
                __('academic.administrasi.transfer_student.columns.name'),
                __('academic.administrasi.transfer_student.columns.entry_period'),
                __('academic.administrasi.transfer_student.columns.degree_level'),
                __('academic.administrasi.transfer_student.columns.study_program'),
                __('academic.administrasi.transfer_student.columns.transfer_type'),
                __('academic.administrasi.transfer_student.columns.origin_university'),
                __('academic.administrasi.transfer_student.columns.origin_study_program'),
                __('academic.administrasi.transfer_student.columns.origin_ipk'),
                __('academic.administrasi.transfer_student.columns.recognized_credits'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'daftar-mahasiswa-pindahan',
        ];
    }

    /**
     * Resolve local institution name from UniversityProfile or CampusSettings.
     */
    public function resolveInstitutionName(): string
    {
        if (Schema::hasTable('university_profiles')) {
            $name = UniversityProfile::query()->value('name');
            if (filled($name)) {
                return (string) $name;
            }
        }

        try {
            $settings = app(CampusSettings::class);
            if (filled($settings->institution_name)) {
                return (string) $settings->institution_name;
            }
        } catch (Throwable) {
            // Fallback below
        }

        return (string) config('app.name', 'Universitas SIAKAD');
    }
}
