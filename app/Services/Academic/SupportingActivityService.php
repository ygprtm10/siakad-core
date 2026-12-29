<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Reports\SupportingActivityReportPage;
use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityLog;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Academic\SupportingActivitySupervisor;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Business, Excel import/export, and logic-free ViewModel service for
 * SIM Akademik Perkuliahan > Kegiatan Pendukung (list-kkn) and
 * Laporan > Perkuliahan > Kegiatan Pendukung (repp-kegiatanpendukung / rep-kegiatanpendukung).
 *
 * All cross-service helper methods are public and every Filament URL call passes panel: 'academic'.
 */
class SupportingActivityService
{
    public const SHEET_INPUT = 'Format Isian';

    public const SHEET_UNITS = 'Daftar Unit';

    public const SHEET_PERIODS = 'Daftar Periode';

    public const SHEET_TYPES = 'Daftar Jenis Kegiatan';

    /**
     * Exact 13-column headers for Sheet 1 (Format Isian) matching Template Kegiatan Pendukung.xlsx.
     *
     * @var list<string>
     */
    public const TEMPLATE_INPUT_HEADERS = [
        'Unit (Lihat Daftar Unit)',
        'Periode Akademik (Lihat Daftar Periode)',
        'Jenis Kegiatan (Lihat Daftar Jenis Kegiatan)',
        'Nama Kegiatan',
        'Nama Kegiatan (EN)',
        'NIM Mahasiswa',
        'NIP Pembimbing (pisah dengan "," jika lebih dari 1)',
        'Nama Instansi',
        'Nama Kelompok',
        'Tanggal Mulai (YYYY-MM-DD)',
        'Tanggal Selesai (YYYY-MM-DD)',
        'Nomor SK',
        'Tanggal SK (YYYY-MM-DD)',
    ];

    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly YudisiumPeriodService $yudisiumPeriodService,
        public readonly YudisiumService $yudisiumService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Canonical activity type options keyed by SEVIMA/PDDikti code.
     *
     * @return array<string, string>
     */
    public static function activityTypeOptions(): array
    {
        return [
            SupportingActivity::TYPE_KKN => __('supporting_activity.activity_types.A01'),
            SupportingActivity::TYPE_INTERNSHIP => __('supporting_activity.activity_types.A02'),
            SupportingActivity::TYPE_PKM => __('supporting_activity.activity_types.A13'),
            SupportingActivity::TYPE_COMPETITION => __('supporting_activity.activity_types.A14'),
            SupportingActivity::TYPE_STUDENT_ACTIVITY => __('supporting_activity.activity_types.A15'),
        ];
    }

    /**
     * Resolve localized activity type label from code.
     */
    public static function activityTypeLabel(?string $code): string
    {
        if ($code === null || trim($code) === '') {
            return '-';
        }

        $options = self::activityTypeOptions();
        $normalized = strtoupper(trim($code));

        return $options[$normalized] ?? $normalized;
    }

    /**
     * Canonical supervisor type options.
     *
     * @return array<string, string>
     */
    public static function supervisorTypeOptions(): array
    {
        return [
            SupportingActivitySupervisor::TYPE_ACADEMIC => __('supporting_activity.supervisor_types.academic'),
            SupportingActivitySupervisor::TYPE_FIELD => __('supporting_activity.supervisor_types.field'),
        ];
    }

    /**
     * Resolve localized supervisor type label.
     */
    public static function supervisorTypeLabel(?string $type): string
    {
        $options = self::supervisorTypeOptions();

        if ($type === null || trim($type) === '') {
            return $options[SupportingActivitySupervisor::TYPE_ACADEMIC];
        }

        return $options[strtolower(trim($type))] ?? ucfirst($type);
    }

    /**
     * Academic period select options ordered descending by period code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Resolve default active (or latest) academic period ID.
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->studyProgramSettingService->resolveDefaultPeriodId();
    }

    /**
     * Hierarchical Unit Kerja options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default University root unit key.
     */
    public function resolveDefaultUnitKey(): string
    {
        return $this->yudisiumService->resolveDefaultUnitKey();
    }

    /**
     * Normalize shorthand unit keys (e.g. "university", "program:2") into canonical
     * StudyProgramSettingService keys ("university:{id}", "faculty:{id}", "study_program:{id}").
     */
    public function normalizeUnitKey(?string $unitKey): string
    {
        $raw = is_string($unitKey) ? trim($unitKey) : '';

        if ($raw === '' || $raw === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return $this->resolveDefaultUnitKey();
        }

        if (str_starts_with($raw, 'program:')) {
            $id = (int) substr($raw, strlen('program:'));
            if ($id > 0) {
                return StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $id);
            }
        }

        $options = $this->getUnitFilterOptions();
        if (isset($options[$raw])) {
            return $raw;
        }

        return $this->resolveDefaultUnitKey();
    }

    /**
     * Resolve clean human-readable display label for a hierarchical unit key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        $normalized = $this->normalizeUnitKey($unitKey);

        return $this->yudisiumService->resolveUnitLabel($normalized);
    }

    /**
     * Resolve leaf study program IDs under a hierarchical unit key.
     *
     * @return list<int>
     */
    public function resolveLeafStudyProgramIds(?string $unitKey): array
    {
        $normalized = $this->normalizeUnitKey($unitKey);

        return $this->yudisiumService->resolveLeafStudyProgramIds($normalized);
    }

    /**
     * Search students by NIM or full name for searchable Select inputs.
     *
     * @return array<int, string>
     */
    public function searchStudentOptions(?string $search = null, int $limit = 40, array $excludeStudentIds = []): array
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->with('studyProgram')
            ->orderBy('nim');

        if ($excludeStudentIds !== []) {
            $query->whereNotIn('id', $excludeStudentIds);
        }

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('nim', 'like', $like)
                    ->orWhere('full_name', 'like', $like);
            });
        }

        return $query
            ->limit(max(1, $limit))
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s - %s', $student->nim, $student->full_name),
            ])
            ->all();
    }

    /**
     * Resolve a single student option label by ID for searchable Filament Selects.
     */
    public function getStudentOptionLabel(mixed $studentId): ?string
    {
        if (! is_numeric($studentId) || (int) $studentId <= 0) {
            return null;
        }

        $student = Student::query()->withoutUnitScope()->find((int) $studentId);

        if (! $student instanceof Student) {
            return null;
        }

        return sprintf('%s - %s', $student->nim, $student->full_name);
    }

    /**
     * Build searchable Lecturer options ("NIP - Full Name with Titles").
     *
     * @return array<int, string>
     */
    public function getLecturerSelectOptions(?int $includeId = null): array
    {
        return Lecturer::query()
            ->withoutUnitScope()
            ->where(static function (Builder $query) use ($includeId): void {
                $query->where('is_active', true);
                if ($includeId !== null && $includeId > 0) {
                    $query->orWhereKey($includeId);
                }
            })
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(static function (Lecturer $lecturer): array {
                $code = filled($lecturer->nip) ? (string) $lecturer->nip : (string) ($lecturer->nidn ?? '');
                $label = $code !== ''
                    ? sprintf('%s - %s', $code, $lecturer->full_name_with_titles)
                    : $lecturer->full_name_with_titles;

                return [(int) $lecturer->getKey() => $label];
            })
            ->all();
    }

    /**
     * Build supervisor select options belonging to a specific SupportingActivity.
     *
     * @return array<int, string>
     */
    public function getActivitySupervisorOptions(SupportingActivity $activity, ?int $includeId = null): array
    {
        $query = SupportingActivitySupervisor::query()
            ->where('supporting_activity_id', (int) $activity->getKey())
            ->orderBy('sort_order')
            ->orderBy('id');

        $rows = $query->get();

        if ($includeId !== null && $includeId > 0 && ! $rows->contains('id', $includeId)) {
            $extra = SupportingActivitySupervisor::query()->find($includeId);
            if ($extra instanceof SupportingActivitySupervisor) {
                $rows->push($extra);
            }
        }

        return $rows
            ->mapWithKeys(static fn (SupportingActivitySupervisor $supervisor): array => [
                (int) $supervisor->getKey() => sprintf(
                    '%s (%s)',
                    $supervisor->name,
                    self::supervisorTypeLabel($supervisor->supervisor_type),
                ),
            ])
            ->all();
    }

    /**
     * Sync supporting_activity_study_programs pivot rows cleanly.
     * Defaults to leaf study program IDs of $activity->unit_key when $studyProgramIds is empty.
     *
     * @param  array<int, mixed>  $studyProgramIds
     */
    public function syncStudyPrograms(SupportingActivity $activity, array $studyProgramIds): void
    {
        $normalized = $this->yudisiumPeriodService->normalizeStudyProgramIds($studyProgramIds);

        if ($normalized === []) {
            $normalized = $this->resolveLeafStudyProgramIds($activity->unit_key);
        }

        $activity->studyPrograms()->sync($normalized);
    }

    /**
     * Atomically create a SupportingActivity and attach its Sebaran Program Studi.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $studyProgramIds
     */
    public function createActivity(array $data, array $studyProgramIds = []): SupportingActivity
    {
        $payload = $this->normalizeActivityPayload($data);

        return DB::transaction(function () use ($payload, $studyProgramIds): SupportingActivity {
            /** @var SupportingActivity $activity */
            $activity = SupportingActivity::query()->create($payload);
            $this->syncStudyPrograms($activity, $studyProgramIds);

            return $activity->fresh(['academicPeriod', 'studyPrograms.faculty']) ?? $activity;
        });
    }

    /**
     * Atomically update a SupportingActivity and sync its Sebaran Program Studi.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $studyProgramIds
     */
    public function updateActivity(SupportingActivity $activity, array $data, array $studyProgramIds = []): SupportingActivity
    {
        $payload = $this->normalizeActivityPayload($data);

        return DB::transaction(function () use ($activity, $payload, $studyProgramIds): SupportingActivity {
            $activity->update($payload);
            $this->syncStudyPrograms($activity, $studyProgramIds);

            return $activity->fresh(['academicPeriod', 'studyPrograms.faculty']) ?? $activity;
        });
    }

    /**
     * Delete a SupportingActivity atomically along with its related child rows.
     */
    public function deleteActivity(SupportingActivity $activity): void
    {
        DB::transaction(static function () use ($activity): void {
            $activity->logs()->delete();
            $activity->supervisors()->delete();
            $activity->participants()->delete();
            $activity->studyPrograms()->detach();
            $activity->delete();
        });
    }

    /**
     * Build shared 2-column Activity Summary Strip payload used on
     * Peserta, Pembimbing, and Rincian Kegiatan pages.
     *
     * @return array{
     *     academic_period: string,
     *     activity_type: string,
     *     name: string,
     *     unit: string,
     *     institution: string,
     *     group_name: string
     * }
     */
    public function buildActivitySummaryHeader(SupportingActivity $activity): array
    {
        $activity->loadMissing(['academicPeriod']);

        return [
            'academic_period' => (string) ($activity->academicPeriod?->name ?? '-'),
            'activity_type' => self::activityTypeLabel($activity->activity_type_code),
            'name' => (string) $activity->name,
            'unit' => filled($activity->unit_label)
                ? (string) $activity->unit_label
                : $this->resolveUnitLabel($activity->unit_key),
            'institution' => (string) $activity->institution_name,
            'group_name' => filled($activity->group_name) ? (string) $activity->group_name : '-',
        ];
    }

    /**
     * Build attached Sebaran Program Studi grouped by Faculty for ViewSupportingActivity.
     *
     * @return list<array{
     *     faculty_id: int,
     *     faculty_name: string,
     *     programs: list<array{id: int, label: string}>
     * }>
     */
    public function buildGroupedStudyProgramsForDisplay(SupportingActivity $activity): array
    {
        if (! Schema::hasTable('supporting_activity_study_programs')) {
            return [];
        }

        $attachedIds = $activity->relationLoaded('studyPrograms')
            ? $activity->studyPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all()
            : $activity->studyPrograms()->withoutUnitScope()->pluck('ref_study_programs.id')->map(static fn (mixed $id): int => (int) $id)->all();

        if ($attachedIds === []) {
            return [];
        }

        $attachedLookup = array_flip($attachedIds);
        $tree = $this->yudisiumPeriodService->buildFacultyProgramTree();
        $groups = [];

        foreach ($tree['faculties'] as $faculty) {
            $matched = array_values(array_filter(
                $faculty['programs'],
                static fn (array $program): bool => isset($attachedLookup[(int) $program['id']]),
            ));

            if ($matched === []) {
                continue;
            }

            $groups[] = [
                'faculty_id' => (int) $faculty['id'],
                'faculty_name' => (string) $faculty['name'],
                'programs' => $matched,
            ];
        }

        return $groups;
    }

    /**
     * Build logic-free detail ViewModel for ViewSupportingActivity (Data Kegiatan).
     *
     * @return array<string, mixed>
     */
    public function buildActivityViewDetailData(SupportingActivity $activity): array
    {
        $activity->loadMissing(['academicPeriod', 'studyPrograms.faculty']);

        return [
            'unit_label' => filled($activity->unit_label)
                ? (string) $activity->unit_label
                : $this->resolveUnitLabel($activity->unit_key),
            'academic_period_name' => (string) ($activity->academicPeriod?->name ?? '-'),
            'activity_type_label' => self::activityTypeLabel($activity->activity_type_code),
            'name' => (string) $activity->name,
            'name_en' => filled($activity->name_en) ? (string) $activity->name_en : '-',
            'group_name' => filled($activity->group_name) ? (string) $activity->group_name : '-',
            'institution_name' => (string) $activity->institution_name,
            'institution_address' => filled($activity->institution_address) ? (string) $activity->institution_address : '-',
            'start_date_formatted' => $this->formatDateDisplay($activity->start_date),
            'end_date_formatted' => $this->formatDateDisplay($activity->end_date),
            'sk_number' => filled($activity->sk_number) ? (string) $activity->sk_number : '-',
            'sk_date_formatted' => $this->formatDateDisplay($activity->sk_date),
            'grouped_study_programs' => $this->buildGroupedStudyProgramsForDisplay($activity),
        ];
    }

    /**
     * Format escaped stacked HTML for the list table Pembimbing column,
     * grouped by supervisor type (bold Pembimbing Lapangan / Dosen Pembimbing + numbered list).
     */
    public function formatSupervisorsColumnHtml(SupportingActivity $activity): HtmlString
    {
        $supervisors = $activity->relationLoaded('supervisors')
            ? $activity->supervisors
            : $activity->supervisors()->get();

        if ($supervisors->isEmpty()) {
            return new HtmlString('<span style="opacity: 0.65;">-</span>');
        }

        $fieldSupervisors = $supervisors
            ->where('supervisor_type', SupportingActivitySupervisor::TYPE_FIELD)
            ->values();
        $academicSupervisors = $supervisors
            ->where('supervisor_type', SupportingActivitySupervisor::TYPE_ACADEMIC)
            ->values();

        $blocks = [];

        if ($fieldSupervisors->isNotEmpty()) {
            $lines = ['<div style="font-weight: 700;">'.e(self::supervisorTypeLabel(SupportingActivitySupervisor::TYPE_FIELD)).'</div>'];
            foreach ($fieldSupervisors as $idx => $sup) {
                $lines[] = '<div>'.e(sprintf('%d. %s', $idx + 1, (string) $sup->name)).'</div>';
            }
            $blocks[] = '<div>'.implode('', $lines).'</div>';
        }

        if ($academicSupervisors->isNotEmpty()) {
            $margin = $blocks !== [] ? ' style="margin-top: 0.35rem;"' : '';
            $lines = ['<div style="font-weight: 700;">'.e(self::supervisorTypeLabel(SupportingActivitySupervisor::TYPE_ACADEMIC)).'</div>'];
            foreach ($academicSupervisors as $idx => $sup) {
                $lines[] = '<div>'.e(sprintf('%d. %s', $idx + 1, (string) $sup->name)).'</div>';
            }
            $blocks[] = '<div'.$margin.'>'.implode('', $lines).'</div>';
        }

        return new HtmlString(implode('', $blocks));
    }

    /**
     * Format plain-text grouped supervisors summary for printable HTML/PDF/Excel reports.
     */
    public function formatSupervisorsPlainText(SupportingActivity $activity): string
    {
        $supervisors = $activity->relationLoaded('supervisors')
            ? $activity->supervisors
            : $activity->supervisors()->get();

        if ($supervisors->isEmpty()) {
            return '-';
        }

        $parts = [];
        foreach ([SupportingActivitySupervisor::TYPE_FIELD, SupportingActivitySupervisor::TYPE_ACADEMIC] as $type) {
            $group = $supervisors->where('supervisor_type', $type)->values();
            if ($group->isEmpty()) {
                continue;
            }

            $lines = [self::supervisorTypeLabel($type).':'];
            foreach ($group as $idx => $sup) {
                $lines[] = sprintf('%d. %s', $idx + 1, (string) $sup->name);
            }
            $parts[] = implode("\n", $lines);
        }

        return implode("\n", $parts);
    }

    /**
     * Format attached study programs for list table / report display, falling back to unit_label.
     */
    public function formatStudyProgramsDisplay(SupportingActivity $activity, int $limit = 3): string
    {
        $programs = $activity->relationLoaded('studyPrograms')
            ? $activity->studyPrograms
            : $activity->studyPrograms()->withoutUnitScope()->orderBy('degree_level')->orderBy('name')->get();

        if ($programs->isEmpty()) {
            return filled($activity->unit_label)
                ? (string) $activity->unit_label
                : $this->resolveUnitLabel($activity->unit_key);
        }

        $labels = $programs
            ->map(static fn (StudyProgram $program): string => $program->formatted_name)
            ->values()
            ->all();

        if (count($labels) <= $limit) {
            return implode(', ', $labels);
        }

        $shown = array_slice($labels, 0, $limit);
        $remaining = count($labels) - $limit;

        return sprintf('%s (+%d)', implode(', ', $shown), $remaining);
    }

    /**
     * Dynamically check whether the student already has at least one conversion grade
     * in student_grade_conversions for the activity's academic period.
     */
    public function hasConversionGradeForPeriod(Student $student, int $academicPeriodId): bool
    {
        if (! Schema::hasTable('student_grade_conversions') || $academicPeriodId <= 0) {
            return false;
        }

        return StudentGradeConversion::query()
            ->where('student_id', (int) $student->getKey())
            ->where('ref_academic_period_id', $academicPeriodId)
            ->exists();
    }

    /**
     * Resolve the existing SIM Akademik Konversi Nilai URL for a student & period,
     * always passing panel: 'academic' explicitly.
     */
    public function resolveStudentConversionUrl(Student $student, int $academicPeriodId): string
    {
        return StudentResource::getUrl(
            'grade-conversions',
            [
                'record' => $student,
                'period_id' => $academicPeriodId,
            ],
            panel: 'academic',
        );
    }

    /**
     * Resolve the student's semester number for the given academic period (falling back to current_semester).
     */
    public function resolveStudentSemesterForPeriod(Student $student, int $academicPeriodId): int
    {
        if (Schema::hasTable('student_semester_statuses') && $academicPeriodId > 0) {
            $akm = $student->relationLoaded('semesterStatuses')
                ? $student->semesterStatuses->first(
                    static fn (StudentSemesterStatus $row): bool => (int) $row->ref_academic_period_id === $academicPeriodId,
                )
                : StudentSemesterStatus::query()
                    ->where('student_id', (int) $student->getKey())
                    ->where('ref_academic_period_id', $academicPeriodId)
                    ->first();

            if ($akm instanceof StudentSemesterStatus && (int) $akm->semester > 0) {
                return (int) $akm->semester;
            }
        }

        return max(1, (int) ($student->current_semester ?? 1));
    }

    /**
     * Create or update a participant under a SupportingActivity with duplicate-student validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveParticipant(
        SupportingActivity $activity,
        array $data,
        ?SupportingActivityParticipant $existing = null,
    ): SupportingActivityParticipant {
        $studentId = is_numeric($data['student_id'] ?? null) ? (int) $data['student_id'] : 0;

        if ($studentId <= 0) {
            throw ValidationException::withMessages([
                'student_id' => __('supporting_activity.validation.student_required'),
            ]);
        }

        $duplicate = SupportingActivityParticipant::query()
            ->where('supporting_activity_id', (int) $activity->getKey())
            ->where('student_id', $studentId)
            ->when($existing instanceof SupportingActivityParticipant, static fn (Builder $q): Builder => $q->whereKeyNot($existing->getKey()))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'student_id' => __('supporting_activity.validation.participant_duplicate'),
            ]);
        }

        $isLeader = (bool) ($data['is_leader'] ?? false);

        return DB::transaction(static function () use ($activity, $existing, $studentId, $isLeader): SupportingActivityParticipant {
            if ($existing instanceof SupportingActivityParticipant) {
                $existing->update([
                    'student_id' => $studentId,
                    'is_leader' => $isLeader,
                ]);

                return $existing->fresh(['student.studyProgram']) ?? $existing;
            }

            /** @var SupportingActivityParticipant $created */
            $created = SupportingActivityParticipant::query()->create([
                'supporting_activity_id' => (int) $activity->getKey(),
                'student_id' => $studentId,
                'is_leader' => $isLeader,
            ]);

            return $created->fresh(['student.studyProgram']) ?? $created;
        });
    }

    /**
     * Compute next Pembimbing Ke sort order (max + 1).
     */
    public function nextSupervisorSortOrder(SupportingActivity $activity): int
    {
        $max = (int) SupportingActivitySupervisor::query()
            ->where('supporting_activity_id', (int) $activity->getKey())
            ->max('sort_order');

        return $max + 1;
    }

    /**
     * Create or update a SupportingActivitySupervisor (academic lecturer or field supervisor).
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSupervisor(
        SupportingActivity $activity,
        array $data,
        ?SupportingActivitySupervisor $existing = null,
    ): SupportingActivitySupervisor {
        $type = strtolower(trim((string) ($data['supervisor_type'] ?? SupportingActivitySupervisor::TYPE_ACADEMIC)));
        if (! in_array($type, [SupportingActivitySupervisor::TYPE_ACADEMIC, SupportingActivitySupervisor::TYPE_FIELD], true)) {
            $type = SupportingActivitySupervisor::TYPE_ACADEMIC;
        }

        $employeeId = null;
        $name = trim((string) ($data['name'] ?? ''));
        $phone = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;
        $email = filled($data['email'] ?? null) ? trim((string) $data['email']) : null;

        if ($type === SupportingActivitySupervisor::TYPE_ACADEMIC) {
            $employeeId = is_numeric($data['employee_id'] ?? null) ? (int) $data['employee_id'] : 0;
            $lecturer = $employeeId > 0 ? Lecturer::query()->withoutUnitScope()->find($employeeId) : null;

            if (! $lecturer instanceof Lecturer) {
                throw ValidationException::withMessages([
                    'employee_id' => __('supporting_activity.validation.lecturer_required'),
                ]);
            }

            $name = $lecturer->full_name_with_titles;
            $phone = $phone ?? $lecturer->primary_phone;
            $email = $email ?? $lecturer->primary_email;
        } elseif ($name === '') {
            throw ValidationException::withMessages([
                'name' => __('supporting_activity.validation.supervisor_name_required'),
            ]);
        }

        $sortOrder = is_numeric($data['sort_order'] ?? null) && (int) $data['sort_order'] > 0
            ? (int) $data['sort_order']
            : ($existing instanceof SupportingActivitySupervisor
                ? (int) $existing->sort_order
                : $this->nextSupervisorSortOrder($activity));

        $payload = [
            'supporting_activity_id' => (int) $activity->getKey(),
            'supervisor_type' => $type,
            'employee_id' => $employeeId,
            'name' => Str::limit($name, 180, ''),
            'phone' => $phone !== null ? Str::limit($phone, 40, '') : null,
            'email' => $email !== null ? Str::limit($email, 150, '') : null,
            'sort_order' => $sortOrder,
        ];

        return DB::transaction(static function () use ($existing, $payload): SupportingActivitySupervisor {
            if ($existing instanceof SupportingActivitySupervisor) {
                $existing->update($payload);

                return $existing->fresh(['lecturer']) ?? $existing;
            }

            /** @var SupportingActivitySupervisor $created */
            $created = SupportingActivitySupervisor::query()->create($payload);

            return $created->fresh(['lecturer']) ?? $created;
        });
    }

    /**
     * Delete a supervisor cleanly, blocking with ValidationException when referenced by activity logs.
     */
    public function deleteSupervisor(SupportingActivitySupervisor $supervisor): void
    {
        if ($supervisor->logs()->exists()) {
            throw ValidationException::withMessages([
                'supervisor' => __('supporting_activity.validation.cannot_delete_supervisor_with_logs'),
            ]);
        }

        $supervisor->delete();
    }

    /**
     * Create or update a SupportingActivityLog (Rincian Kegiatan) with normalized Repeater links & attachments.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveLog(
        SupportingActivity $activity,
        array $data,
        ?SupportingActivityLog $existing = null,
        ?User $author = null,
    ): SupportingActivityLog {
        $supervisorId = is_numeric($data['supporting_activity_supervisor_id'] ?? null)
            ? (int) $data['supporting_activity_supervisor_id']
            : 0;

        $supervisor = SupportingActivitySupervisor::query()
            ->where('supporting_activity_id', (int) $activity->getKey())
            ->find($supervisorId);

        if (! $supervisor instanceof SupportingActivitySupervisor) {
            throw ValidationException::withMessages([
                'supporting_activity_supervisor_id' => __('supporting_activity.validation.supervisor_required'),
            ]);
        }

        $activityDate = $this->parseDateString($data['activity_date'] ?? null);
        if ($activityDate === null) {
            throw ValidationException::withMessages([
                'activity_date' => __('supporting_activity.validation.activity_date_required'),
            ]);
        }

        $links = $this->normalizeLinks($data['supporting_links'] ?? []);
        $attachments = $this->normalizeAttachments($data['supporting_attachments'] ?? []);

        $effectiveAuthor = $author ?? (Auth::user() instanceof User ? Auth::user() : null);

        $payload = [
            'supporting_activity_id' => (int) $activity->getKey(),
            'supporting_activity_supervisor_id' => (int) $supervisor->getKey(),
            'activity_date' => $activityDate,
            'topic' => filled($data['topic'] ?? null) ? Str::limit(trim((string) $data['topic']), 255, '') : null,
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'supporting_links' => $links,
            'supporting_attachments' => $attachments,
        ];

        if (! $existing instanceof SupportingActivityLog) {
            $payload['author_user_id'] = $effectiveAuthor?->getKey();
            $payload['author_name'] = Str::limit(
                trim((string) ($effectiveAuthor?->name ?? 'Administrator')),
                150,
                '',
            );
        }

        return DB::transaction(static function () use ($existing, $payload): SupportingActivityLog {
            if ($existing instanceof SupportingActivityLog) {
                $existing->update($payload);

                return $existing->fresh(['supervisor', 'author']) ?? $existing;
            }

            /** @var SupportingActivityLog $created */
            $created = SupportingActivityLog::query()->create($payload);

            return $created->fresh(['supervisor', 'author']) ?? $created;
        });
    }

    /**
     * Prepare Repeater-ready form data for EditSupportingActivityLog.
     *
     * @return array<string, mixed>
     */
    public function formatLogFormData(SupportingActivityLog $log): array
    {
        $links = array_values(array_filter(
            (array) ($log->supporting_links ?? []),
            static fn (mixed $url): bool => is_string($url) && trim($url) !== '',
        ));

        $attachments = [];
        foreach ((array) ($log->supporting_attachments ?? []) as $path) {
            if (is_string($path) && trim($path) !== '') {
                $attachments[] = ['file' => trim($path)];
            }
        }

        return [
            'activity_date' => $log->activity_date?->toDateString(),
            'supporting_activity_supervisor_id' => (int) $log->supporting_activity_supervisor_id,
            'topic' => $log->topic,
            'description' => $log->description,
            'supporting_links' => $links !== [] ? $links : [''],
            'supporting_attachments' => $attachments !== [] ? $attachments : [['file' => null]],
        ];
    }

    /**
     * Build logic-free detail ViewModel for ViewSupportingActivityLog.
     *
     * @return array<string, mixed>
     */
    public function buildLogDetailViewData(SupportingActivityLog $log): array
    {
        $log->loadMissing(['supervisor']);

        $links = array_values(array_filter(
            (array) ($log->supporting_links ?? []),
            static fn (mixed $url): bool => is_string($url) && trim($url) !== '',
        ));

        $attachments = [];
        foreach ((array) ($log->supporting_attachments ?? []) as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }

            $cleanPath = trim($path);
            $attachments[] = [
                'name' => basename($cleanPath),
                'url' => Storage::disk('public')->url($cleanPath),
            ];
        }

        return [
            'activity_date' => $this->formatDateDisplay($log->activity_date),
            'supervisor_name' => (string) ($log->supervisor?->name ?? '-'),
            'supervisor_type_label' => $log->supervisor !== null
                ? self::supervisorTypeLabel($log->supervisor->supervisor_type)
                : '-',
            'author_name' => (string) ($log->author_name ?: '-'),
            'topic' => filled($log->topic) ? (string) $log->topic : '-',
            'description' => filled($log->description) ? (string) $log->description : '-',
            'links' => $links,
            'attachments' => $attachments,
        ];
    }

    /**
     * Build the exact 4-sheet Excel template matching Template Kegiatan Pendukung.xlsx:
     * 1. Format Isian (13 exact columns)
     * 2. Daftar Unit (Kode, Nama Unit — University + Faculties + Study Programs)
     * 3. Daftar Periode (Periode, Nama Periode — ref_academic_periods desc)
     * 4. Daftar Jenis Kegiatan (ID Jenis, Nama Jenis — activityTypeOptions)
     */
    public function buildImportTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Format Isian
        $inputSheet = $spreadsheet->getActiveSheet();
        $inputSheet->setTitle(self::SHEET_INPUT);
        $this->populateSheetHeaders(
            $inputSheet,
            self::TEMPLATE_INPUT_HEADERS,
            [26, 28, 30, 32, 30, 20, 38, 28, 20, 24, 24, 22, 24],
        );
        $inputSheet->getStyle('A2:C500')->getNumberFormat()->setFormatCode('@');
        $inputSheet->getStyle('F2:G500')->getNumberFormat()->setFormatCode('@');
        $inputSheet->getStyle('J2:M500')->getNumberFormat()->setFormatCode('@');

        // Sheet 2: Daftar Unit
        $unitSheet = $spreadsheet->createSheet();
        $unitSheet->setTitle(self::SHEET_UNITS);
        $this->populateSheetHeaders($unitSheet, ['Kode', 'Nama Unit'], [24, 48]);

        $unitRow = 2;
        foreach ($this->buildTemplateUnitRows() as $unit) {
            $unitSheet->setCellValueExplicit([1, $unitRow], $unit['code'], DataType::TYPE_STRING);
            $unitSheet->setCellValueExplicit([2, $unitRow], $unit['name'], DataType::TYPE_STRING);
            $this->applyRowBorders($unitSheet, $unitRow, 2);
            $unitRow++;
        }

        // Sheet 3: Daftar Periode
        $periodSheet = $spreadsheet->createSheet();
        $periodSheet->setTitle(self::SHEET_PERIODS);
        $this->populateSheetHeaders($periodSheet, ['Periode', 'Nama Periode'], [18, 34]);

        $periods = AcademicPeriod::query()->orderByDesc('code')->get();
        $periodRow = 2;
        foreach ($periods as $period) {
            $periodSheet->setCellValueExplicit([1, $periodRow], (string) $period->code, DataType::TYPE_STRING);
            $periodSheet->setCellValueExplicit([2, $periodRow], (string) $period->name, DataType::TYPE_STRING);
            $this->applyRowBorders($periodSheet, $periodRow, 2);
            $periodRow++;
        }

        // Sheet 4: Daftar Jenis Kegiatan
        $typeSheet = $spreadsheet->createSheet();
        $typeSheet->setTitle(self::SHEET_TYPES);
        $this->populateSheetHeaders($typeSheet, ['ID Jenis', 'Nama Jenis'], [16, 36]);

        $typeRow = 2;
        foreach (self::activityTypeOptions() as $code => $label) {
            $typeSheet->setCellValueExplicit([1, $typeRow], (string) $code, DataType::TYPE_STRING);
            $typeSheet->setCellValueExplicit([2, $typeRow], (string) $label, DataType::TYPE_STRING);
            $this->applyRowBorders($typeSheet, $typeRow, 2);
            $typeRow++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Stream a PhpSpreadsheet workbook as a downloadable .xlsx file.
     */
    public function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Stream an Excel report export reusing AcademicClassReportService.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function streamExcelExport(string $title, array $headers, array $rows, string $filename): StreamedResponse
    {
        return $this->classReportService->streamExcelExport($title, $headers, $rows, $filename);
    }

    /**
     * Parse Format Isian from an uploaded .xlsx/.xls file inside DB::transaction,
     * creating or reusing SupportingActivity records, attaching students by NIM,
     * and attaching comma-separated academic supervisors by NIP/NIDN.
     *
     * @return array{activities_created: int, participants_added: int, supervisors_added: int, skipped: int}
     */
    public function importFromExcel(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            return [
                'activities_created' => 0,
                'participants_added' => 0,
                'supervisors_added' => 0,
                'skipped' => 0,
            ];
        }

        $spreadsheet = null;

        try {
            $spreadsheet = IOFactory::load($absolutePath);
            $sheet = $spreadsheet->getSheetByName(self::SHEET_INPUT) ?? $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestDataRow();

            if ($highestRow < 2) {
                return [
                    'activities_created' => 0,
                    'participants_added' => 0,
                    'supervisors_added' => 0,
                    'skipped' => 0,
                ];
            }

            $unitLookup = $this->buildUnitImportLookup();
            $periodLookup = $this->buildPeriodImportLookup();
            $typeLookup = $this->buildActivityTypeImportLookup();

            $studentsByNim = Student::query()
                ->withoutUnitScope()
                ->get()
                ->keyBy(static fn (Student $student): string => Str::lower(trim((string) $student->nim)));

            $lecturersByIdentifier = [];
            foreach (Lecturer::query()->withoutUnitScope()->get() as $lecturer) {
                if (filled($lecturer->nip)) {
                    $lecturersByIdentifier[Str::lower(trim((string) $lecturer->nip))] = $lecturer;
                }
                if (filled($lecturer->nidn)) {
                    $lecturersByIdentifier[Str::lower(trim((string) $lecturer->nidn))] = $lecturer;
                }
            }

            $rows = [];
            for ($rowNum = 2; $rowNum <= $highestRow; $rowNum++) {
                $unitRaw = trim((string) $sheet->getCell([1, $rowNum])->getFormattedValue());
                $periodRaw = trim((string) $sheet->getCell([2, $rowNum])->getFormattedValue());
                $typeRaw = trim((string) $sheet->getCell([3, $rowNum])->getFormattedValue());
                $name = trim((string) $sheet->getCell([4, $rowNum])->getFormattedValue());
                $nameEn = trim((string) $sheet->getCell([5, $rowNum])->getFormattedValue());
                $nimRaw = trim((string) $sheet->getCell([6, $rowNum])->getFormattedValue());
                $nipsRaw = trim((string) $sheet->getCell([7, $rowNum])->getFormattedValue());
                $institution = trim((string) $sheet->getCell([8, $rowNum])->getFormattedValue());
                $groupName = trim((string) $sheet->getCell([9, $rowNum])->getFormattedValue());
                $startDate = $this->parseExcelDateCell($sheet, 10, $rowNum);
                $endDate = $this->parseExcelDateCell($sheet, 11, $rowNum);
                $skNumber = trim((string) $sheet->getCell([12, $rowNum])->getFormattedValue());
                $skDate = $this->parseExcelDateCell($sheet, 13, $rowNum);

                // Ignore completely blank trailing rows
                if (
                    $unitRaw === ''
                    && $periodRaw === ''
                    && $typeRaw === ''
                    && $name === ''
                    && $nimRaw === ''
                    && $nipsRaw === ''
                    && $institution === ''
                ) {
                    continue;
                }

                $rows[] = [
                    'unit' => $unitRaw,
                    'period' => $periodRaw,
                    'type' => $typeRaw,
                    'name' => $name,
                    'name_en' => $nameEn,
                    'nim' => $nimRaw,
                    'nips' => $nipsRaw,
                    'institution' => $institution,
                    'group_name' => $groupName,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'sk_number' => $skNumber,
                    'sk_date' => $skDate,
                ];
            }

            return DB::transaction(function () use (
                $rows,
                $unitLookup,
                $periodLookup,
                $typeLookup,
                $studentsByNim,
                $lecturersByIdentifier,
            ): array {
                $activitiesCreated = 0;
                $participantsAdded = 0;
                $supervisorsAdded = 0;
                $skipped = 0;

                foreach ($rows as $row) {
                    $resolvedUnit = $unitLookup[Str::lower($row['unit'])] ?? null;
                    $resolvedPeriod = $periodLookup[Str::lower($row['period'])] ?? null;
                    $resolvedType = $typeLookup[Str::lower($row['type'])] ?? null;

                    if (
                        $resolvedUnit === null
                        || ! $resolvedPeriod instanceof AcademicPeriod
                        || $resolvedType === null
                        || $row['name'] === ''
                    ) {
                        $skipped++;

                        continue;
                    }

                    $normalizedGroup = $row['group_name'] !== '' ? Str::limit($row['group_name'], 120, '') : null;
                    $normalizedName = Str::limit($row['name'], 255, '');

                    $existingQuery = SupportingActivity::query()
                        ->where('ref_academic_period_id', (int) $resolvedPeriod->getKey())
                        ->where('unit_key', $resolvedUnit['unit_key'])
                        ->where('activity_type_code', $resolvedType)
                        ->where('name', $normalizedName);

                    if ($normalizedGroup === null) {
                        $existingQuery->whereNull('group_name');
                    } else {
                        $existingQuery->where('group_name', $normalizedGroup);
                    }

                    /** @var SupportingActivity|null $activity */
                    $activity = $existingQuery->first();

                    if (! $activity instanceof SupportingActivity) {
                        $institutionName = $row['institution'] !== '' ? Str::limit($row['institution'], 255, '') : '-';

                        /** @var SupportingActivity $activity */
                        $activity = SupportingActivity::query()->create([
                            'ref_academic_period_id' => (int) $resolvedPeriod->getKey(),
                            'unit_key' => $resolvedUnit['unit_key'],
                            'unit_label' => Str::limit($resolvedUnit['unit_label'], 180, ''),
                            'activity_type_code' => $resolvedType,
                            'name' => $normalizedName,
                            'name_en' => $row['name_en'] !== '' ? Str::limit($row['name_en'], 255, '') : null,
                            'group_name' => $normalizedGroup,
                            'institution_name' => $institutionName,
                            'institution_address' => '-',
                            'start_date' => $row['start_date'],
                            'end_date' => $row['end_date'],
                            'sk_number' => $row['sk_number'] !== '' ? Str::limit($row['sk_number'], 120, '') : null,
                            'sk_date' => $row['sk_date'],
                        ]);

                        $this->syncStudyPrograms($activity, []);
                        $activitiesCreated++;
                    }

                    // Attach participant by NIM if found
                    if ($row['nim'] !== '') {
                        $student = $studentsByNim->get(Str::lower($row['nim']));
                        if ($student instanceof Student) {
                            $participant = SupportingActivityParticipant::query()->firstOrCreate(
                                [
                                    'supporting_activity_id' => (int) $activity->getKey(),
                                    'student_id' => (int) $student->getKey(),
                                ],
                                [
                                    'is_leader' => false,
                                ],
                            );

                            if ($participant->wasRecentlyCreated) {
                                $participantsAdded++;
                            }
                        }
                    }

                    // Split comma-separated NIP Pembimbing and attach academic supervisors
                    if ($row['nips'] !== '') {
                        $nipTokens = array_values(array_unique(array_filter(
                            array_map(static fn (string $token): string => trim($token), explode(',', $row['nips'])),
                            static fn (string $token): bool => $token !== '',
                        )));

                        foreach ($nipTokens as $nipToken) {
                            $lecturer = $lecturersByIdentifier[Str::lower($nipToken)] ?? null;
                            if (! $lecturer instanceof Lecturer) {
                                continue;
                            }

                            $exists = SupportingActivitySupervisor::query()
                                ->where('supporting_activity_id', (int) $activity->getKey())
                                ->where('supervisor_type', SupportingActivitySupervisor::TYPE_ACADEMIC)
                                ->where('employee_id', (int) $lecturer->getKey())
                                ->exists();

                            if ($exists) {
                                continue;
                            }

                            SupportingActivitySupervisor::query()->create([
                                'supporting_activity_id' => (int) $activity->getKey(),
                                'supervisor_type' => SupportingActivitySupervisor::TYPE_ACADEMIC,
                                'employee_id' => (int) $lecturer->getKey(),
                                'name' => Str::limit($lecturer->full_name_with_titles, 180, ''),
                                'phone' => $lecturer->primary_phone !== null ? Str::limit($lecturer->primary_phone, 40, '') : null,
                                'email' => $lecturer->primary_email !== null ? Str::limit($lecturer->primary_email, 150, '') : null,
                                'sort_order' => $this->nextSupervisorSortOrder($activity),
                            ]);

                            $supervisorsAdded++;
                        }
                    }
                }

                return [
                    'activities_created' => $activitiesCreated,
                    'participants_added' => $participantsAdded,
                    'supervisors_added' => $supervisorsAdded,
                    'skipped' => $skipped,
                ];
            });
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }

    /**
     * Build logic-free payload for Laporan > Perkuliahan > Kegiatan Pendukung
     * (/academic/rep-kegiatanpendukung — HTML, PDF, and Excel).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildReportData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null) && (int) $filters['period_id'] > 0
            ? (int) $filters['period_id']
            : null;
        $unitKey = filled($filters['unit'] ?? $filters['unit_key'] ?? null)
            ? $this->normalizeUnitKey((string) ($filters['unit'] ?? $filters['unit_key']))
            : $this->resolveDefaultUnitKey();
        $activityTypeCode = filled($filters['activity_type_code'] ?? null)
            ? strtoupper(trim((string) $filters['activity_type_code']))
            : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $query = SupportingActivity::query()
            ->with(['academicPeriod', 'studyPrograms', 'supervisors'])
            ->withCount('participants');

        if ($periodId !== null) {
            $query->where('ref_academic_period_id', $periodId);
        }

        if ($activityTypeCode !== null && array_key_exists($activityTypeCode, self::activityTypeOptions())) {
            $query->where('activity_type_code', $activityTypeCode);
        }

        $this->applyUnitScopeConstraint($query, $unitKey);

        /** @var Collection<int, SupportingActivity> $activities */
        $activities = $query
            ->orderByDesc('ref_academic_period_id')
            ->orderBy('activity_type_code')
            ->orderBy('name')
            ->get();

        $rows = [];
        $excelRows = [];

        foreach ($activities as $idx => $activity) {
            $periodName = (string) ($activity->academicPeriod?->name ?? '-');
            $unitAndPrograms = $this->formatStudyProgramsDisplay($activity, 4);
            $typeLabel = self::activityTypeLabel($activity->activity_type_code);
            $groupName = filled($activity->group_name) ? (string) $activity->group_name : '-';
            $supervisorsText = $this->formatSupervisorsPlainText($activity);
            $participantsCount = (int) ($activity->participants_count ?? 0);
            $startFormatted = $this->formatDateDisplay($activity->start_date);
            $endFormatted = $this->formatDateDisplay($activity->end_date);
            $skNumber = filled($activity->sk_number) ? (string) $activity->sk_number : '-';

            $rows[] = [
                'no' => $idx + 1,
                'period' => $periodName,
                'unit_and_programs' => $unitAndPrograms,
                'activity_type' => $typeLabel,
                'name' => (string) $activity->name,
                'group_name' => $groupName,
                'institution_name' => (string) $activity->institution_name,
                'supervisors' => $supervisorsText,
                'participants_count' => $participantsCount,
                'start_date' => $startFormatted,
                'end_date' => $endFormatted,
                'sk_number' => $skNumber,
            ];

            $excelRows[] = [
                (string) ($idx + 1),
                $periodName,
                $unitAndPrograms,
                $typeLabel,
                (string) $activity->name,
                $groupName,
                (string) $activity->institution_name,
                str_replace("\n", '; ', $supervisorsText),
                (string) $participantsCount,
                $startFormatted,
                $endFormatted,
                $skNumber,
            ];
        }

        $selectedPeriod = $periodId !== null ? AcademicPeriod::query()->find($periodId) : null;

        return [
            'title' => __('supporting_activity.report.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => SupportingActivityReportPage::getUrl([], panel: 'academic'),
            'meta' => [
                'period' => $selectedPeriod instanceof AcademicPeriod
                    ? (string) $selectedPeriod->name
                    : __('supporting_activity.filters.all_periods'),
                'unit' => $this->resolveUnitLabel($unitKey),
                'activity_type' => $activityTypeCode !== null
                    ? self::activityTypeLabel($activityTypeCode)
                    : __('supporting_activity.filters.all_types'),
            ],
            'rows' => $rows,
            'excel_headers' => [
                __('supporting_activity.report.columns.no'),
                __('supporting_activity.report.columns.period'),
                __('supporting_activity.report.columns.unit_and_programs'),
                __('supporting_activity.report.columns.activity_type'),
                __('supporting_activity.report.columns.name'),
                __('supporting_activity.report.columns.group_name'),
                __('supporting_activity.report.columns.institution'),
                __('supporting_activity.report.columns.supervisors'),
                __('supporting_activity.report.columns.participants_count'),
                __('supporting_activity.report.columns.start_date'),
                __('supporting_activity.report.columns.end_date'),
                __('supporting_activity.report.columns.sk_number'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'laporan-kegiatan-pendukung',
        ];
    }

    /**
     * Apply hierarchical Unit filter to a SupportingActivity query (matching unit_key or attached study programs).
     *
     * @param  Builder<SupportingActivity>  $query
     * @return Builder<SupportingActivity>
     */
    public function applyUnitScopeConstraint(Builder $query, ?string $unitKey): Builder
    {
        $normalized = $this->normalizeUnitKey($unitKey);
        [$unitType] = $this->studyProgramSettingService->parseUnitKey($normalized);

        if ($unitType === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return $query;
        }

        $programIds = $this->resolveLeafStudyProgramIds($normalized);

        return $query->where(static function (Builder $inner) use ($normalized, $programIds): void {
            $inner->where('unit_key', $normalized);

            if ($programIds !== []) {
                $inner->orWhereHas('studyPrograms', static fn (Builder $sp): Builder => $sp
                    ->withoutUnitScope()
                    ->whereIn('ref_study_programs.id', $programIds));
            }
        });
    }

    /**
     * Format a date value cleanly for Indonesian/English UI display.
     */
    public function formatDateDisplay(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        if ($date instanceof CarbonInterface) {
            return AcademicPeriod::formatLocalizedDate($date) ?? $date->format('d-m-Y');
        }

        try {
            $parsed = Carbon::parse((string) $date);

            return AcademicPeriod::formatLocalizedDate($parsed) ?? $parsed->format('d-m-Y');
        } catch (Throwable) {
            return '-';
        }
    }

    /**
     * Build dynamic rows for Sheet 2 (Daftar Unit) of the Excel template.
     *
     * @return list<array{code: string, name: string, unit_key: string}>
     */
    public function buildTemplateUnitRows(): array
    {
        $rows = [];
        $university = UniversityProfile::query()->first();

        if ($university instanceof UniversityProfile) {
            $uniCode = filled($university->code) ? trim((string) $university->code) : 'UNIV';
            $rows[] = [
                'code' => $uniCode,
                'name' => (string) $university->name,
                'unit_key' => StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
                    (int) $university->getKey(),
                ),
            ];
        }

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($q) => $q->withoutUnitScope()->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($faculties as $faculty) {
            $facCode = filled($faculty->code) ? trim((string) $faculty->code) : 'FAK-'.$faculty->getKey();
            $rows[] = [
                'code' => $facCode,
                'name' => (string) $faculty->name,
                'unit_key' => StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_FACULTY,
                    (int) $faculty->getKey(),
                ),
            ];

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $prodiCode = filled($program->code) ? trim((string) $program->code) : 'PRODI-'.$program->getKey();
                $rows[] = [
                    'code' => $prodiCode,
                    'name' => $program->formatted_name,
                    'unit_key' => StudyProgramSettingService::buildUnitKey(
                        AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                        (int) $program->getKey(),
                    ),
                ];
            }
        }

        return $rows;
    }

    /**
     * Normalize and validate SupportingActivity form data before persistence.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalizeActivityPayload(array $data): array
    {
        $periodId = is_numeric($data['ref_academic_period_id'] ?? null)
            ? (int) $data['ref_academic_period_id']
            : 0;

        if ($periodId <= 0) {
            throw ValidationException::withMessages([
                'ref_academic_period_id' => __('supporting_activity.validation.period_required'),
            ]);
        }

        $typeCode = strtoupper(trim((string) ($data['activity_type_code'] ?? '')));
        if (! array_key_exists($typeCode, self::activityTypeOptions())) {
            throw ValidationException::withMessages([
                'activity_type_code' => __('supporting_activity.validation.type_required'),
            ]);
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => __('supporting_activity.validation.name_required'),
            ]);
        }

        $institutionName = trim((string) ($data['institution_name'] ?? ''));
        if ($institutionName === '') {
            throw ValidationException::withMessages([
                'institution_name' => __('supporting_activity.validation.institution_required'),
            ]);
        }

        $institutionAddress = trim((string) ($data['institution_address'] ?? ''));
        if ($institutionAddress === '') {
            throw ValidationException::withMessages([
                'institution_address' => __('supporting_activity.validation.institution_address_required'),
            ]);
        }

        $unitKey = $this->normalizeUnitKey(is_string($data['unit_key'] ?? null) ? $data['unit_key'] : null);
        $unitLabel = $this->resolveUnitLabel($unitKey);

        $startDate = $this->parseDateString($data['start_date'] ?? null);
        $endDate = $this->parseDateString($data['end_date'] ?? null);

        if ($startDate !== null && $endDate !== null && Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
            throw ValidationException::withMessages([
                'end_date' => __('supporting_activity.validation.end_date_after_start'),
            ]);
        }

        return [
            'ref_academic_period_id' => $periodId,
            'unit_key' => Str::limit($unitKey, 60, ''),
            'unit_label' => Str::limit($unitLabel, 180, ''),
            'activity_type_code' => $typeCode,
            'name' => Str::limit($name, 255, ''),
            'name_en' => filled($data['name_en'] ?? null) ? Str::limit(trim((string) $data['name_en']), 255, '') : null,
            'group_name' => filled($data['group_name'] ?? null) ? Str::limit(trim((string) $data['group_name']), 120, '') : null,
            'institution_name' => Str::limit($institutionName, 255, ''),
            'institution_address' => $institutionAddress,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'sk_number' => filled($data['sk_number'] ?? null) ? Str::limit(trim((string) $data['sk_number']), 120, '') : null,
            'sk_date' => $this->parseDateString($data['sk_date'] ?? null),
        ];
    }

    /**
     * Normalize simple Repeater link arrays into a clean list of non-empty URL strings.
     *
     * @return list<string>
     */
    public function normalizeLinks(mixed $rawLinks): array
    {
        if (! is_array($rawLinks)) {
            return [];
        }

        $links = [];
        foreach ($rawLinks as $item) {
            $url = is_array($item) ? (string) ($item['url'] ?? '') : (is_string($item) ? $item : '');
            $trimmed = trim($url);
            if ($trimmed !== '') {
                $links[] = $trimmed;
            }
        }

        return array_values(array_unique($links));
    }

    /**
     * Normalize Repeater attachment arrays into a clean list of relative public-disk file paths.
     *
     * @return list<string>
     */
    public function normalizeAttachments(mixed $rawAttachments): array
    {
        if (! is_array($rawAttachments)) {
            return [];
        }

        $paths = [];
        foreach ($rawAttachments as $item) {
            if (is_string($item) && trim($item) !== '') {
                $paths[] = trim($item);

                continue;
            }

            if (is_array($item)) {
                $file = $item['file'] ?? null;
                if (is_string($file) && trim($file) !== '') {
                    $paths[] = trim($file);
                } elseif (is_array($file)) {
                    foreach ($file as $nested) {
                        if (is_string($nested) && trim($nested) !== '') {
                            $paths[] = trim($nested);
                        }
                    }
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Parse a scalar date string safely into Y-m-d or null.
     */
    public function parseDateString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        try {
            return Carbon::parse(trim((string) $value))->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Build case-insensitive unit lookup by code, name, or unit_key for Excel import.
     *
     * @return array<string, array{unit_key: string, unit_label: string}>
     */
    private function buildUnitImportLookup(): array
    {
        $lookup = [];

        foreach ($this->buildTemplateUnitRows() as $row) {
            $entry = [
                'unit_key' => $row['unit_key'],
                'unit_label' => $row['name'],
            ];

            $lookup[Str::lower($row['code'])] = $entry;
            $lookup[Str::lower($row['name'])] = $entry;
            $lookup[Str::lower($row['unit_key'])] = $entry;
        }

        return $lookup;
    }

    /**
     * Build case-insensitive academic period lookup by code, name, or ID for Excel import.
     *
     * @return array<string, AcademicPeriod>
     */
    private function buildPeriodImportLookup(): array
    {
        $lookup = [];

        foreach (AcademicPeriod::query()->get() as $period) {
            $lookup[Str::lower(trim((string) $period->code))] = $period;
            $lookup[Str::lower(trim((string) $period->name))] = $period;
            $lookup[(string) $period->getKey()] = $period;
        }

        return $lookup;
    }

    /**
     * Build case-insensitive activity type lookup by code or label for Excel import.
     *
     * @return array<string, string>
     */
    private function buildActivityTypeImportLookup(): array
    {
        $lookup = [];

        foreach (self::activityTypeOptions() as $code => $label) {
            $lookup[Str::lower($code)] = $code;
            $lookup[Str::lower($label)] = $code;
        }

        return $lookup;
    }

    /**
     * Parse either an Excel numeric serial date or a formatted string cell into Y-m-d.
     */
    private function parseExcelDateCell(Worksheet $sheet, int $col, int $row): ?string
    {
        $cell = $sheet->getCell([$col, $row]);
        $raw = $cell->getValue();

        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw))->toDateString();
            } catch (Throwable) {
                // Fall back to formatted string parsing below.
            }
        }

        return $this->parseDateString($cell->getFormattedValue());
    }

    /**
     * Style header row and widths on a PhpSpreadsheet worksheet.
     *
     * @param  list<string>  $headers
     * @param  list<int>  $widths
     */
    private function populateSheetHeaders(Worksheet $sheet, array $headers, array $widths): void
    {
        foreach ($headers as $index => $header) {
            $colNum = $index + 1;
            $sheet->setCellValueExplicit([$colNum, 1], $header, DataType::TYPE_STRING);
            $colLetter = Coordinate::stringFromColumnIndex($colNum);
            $sheet->getColumnDimension($colLetter)->setWidth($widths[$index] ?? 22);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A5F'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
    }

    /**
     * Apply subtle cell borders to a reference data row.
     */
    private function applyRowBorders(Worksheet $sheet, int $rowNum, int $colCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ]);
    }
}
