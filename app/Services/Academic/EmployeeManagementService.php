<?php

namespace App\Services\Academic;

use App\Models\Academic\ClassLecturer;
use App\Models\Academic\Employee;
use App\Models\Academic\FinalProject;
use App\Models\Academic\FinalProjectLog;
use App\Models\Academic\Student;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Operational service for SIM Akademik Portal > Pegawai:
 * hierarchical Home Base options & filtering, transactional bulk quota/status updates,
 * safe deletion guards, and logic-free ViewModel preparation for Cetak Biodata.
 */
class EmployeeManagementService
{
    public function __construct(
        private readonly UniversityProfileSyncService $universityProfileSyncService,
        private readonly SystemSettingService $systemSettingService,
    ) {}

    /**
     * Build hierarchical Home Base select options ordered University -> Faculty -> Study Program.
     *
     * @return array<string, string>
     */
    public function getHomebaseOptions(): array
    {
        $options = [];
        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $options[self::buildHomebaseKey(Employee::HOMEBASE_TYPE_UNIVERSITY, (int) $university->getKey())] = (string) $university->name;

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($faculties as $faculty) {
            $options[self::buildHomebaseKey(Employee::HOMEBASE_TYPE_FACULTY, (int) $faculty->getKey())] = '— '.$faculty->name;

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $options[self::buildHomebaseKey(Employee::HOMEBASE_TYPE_STUDY_PROGRAM, (int) $program->getKey())] = '—— '.$program->formatted_name;
            }
        }

        return $options;
    }

    /**
     * Build a composite-keyed lookup map ("{homebase_type}:{homebase_id}" => label) for zero-N+1 rendering.
     *
     * @return array<string, string>
     */
    public function buildHomebaseLabelMap(): array
    {
        $map = [];

        foreach (UniversityProfile::query()->orderBy('id')->get(['id', 'name']) as $university) {
            $map[self::buildHomebaseKey(Employee::HOMEBASE_TYPE_UNIVERSITY, (int) $university->getKey())] = (string) $university->name;
        }

        foreach (Faculty::query()->orderBy('code')->get(['id', 'name']) as $faculty) {
            $map[self::buildHomebaseKey(Employee::HOMEBASE_TYPE_FACULTY, (int) $faculty->getKey())] = (string) $faculty->name;
        }

        foreach (StudyProgram::query()->withoutUnitScope()->orderBy('code')->get(['id', 'degree_level', 'name']) as $program) {
            $map[self::buildHomebaseKey(Employee::HOMEBASE_TYPE_STUDY_PROGRAM, (int) $program->getKey())] = $program->formatted_name;
        }

        return $map;
    }

    /**
     * Apply hierarchical Home Base filtering so selecting a University or Faculty also matches descendant units.
     *
     * @param  Builder<Employee>  $query
     * @return Builder<Employee>
     */
    public function applyHomebaseFilter(Builder $query, ?string $homebaseKey): Builder
    {
        [$unitType, $unitId] = self::parseHomebaseKey($homebaseKey);

        if ($unitType === null || $unitId === null) {
            return $query;
        }

        if ($unitType === Employee::HOMEBASE_TYPE_UNIVERSITY) {
            $facultyIds = Faculty::query()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            $programIds = StudyProgram::query()->withoutUnitScope()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            return $query->where(static function (Builder $sub) use ($unitId, $facultyIds, $programIds): void {
                $sub->where(static function (Builder $u) use ($unitId): void {
                    $u->where('homebase_type', Employee::HOMEBASE_TYPE_UNIVERSITY)
                        ->where('homebase_id', $unitId);
                });

                if ($facultyIds !== []) {
                    $sub->orWhere(static function (Builder $f) use ($facultyIds): void {
                        $f->where('homebase_type', Employee::HOMEBASE_TYPE_FACULTY)
                            ->whereIn('homebase_id', $facultyIds);
                    });
                }

                if ($programIds !== []) {
                    $sub->orWhere(static function (Builder $p) use ($programIds): void {
                        $p->where('homebase_type', Employee::HOMEBASE_TYPE_STUDY_PROGRAM)
                            ->whereIn('homebase_id', $programIds);
                    })->orWhereIn('homebase_program_id', $programIds);
                }
            });
        }

        if ($unitType === Employee::HOMEBASE_TYPE_FACULTY) {
            $programIds = StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $unitId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            return $query->where(static function (Builder $sub) use ($unitId, $programIds): void {
                $sub->where(static function (Builder $f) use ($unitId): void {
                    $f->where('homebase_type', Employee::HOMEBASE_TYPE_FACULTY)
                        ->where('homebase_id', $unitId);
                });

                if ($programIds !== []) {
                    $sub->orWhere(static function (Builder $p) use ($programIds): void {
                        $p->where('homebase_type', Employee::HOMEBASE_TYPE_STUDY_PROGRAM)
                            ->whereIn('homebase_id', $programIds);
                    })->orWhereIn('homebase_program_id', $programIds);
                }
            });
        }

        return $query->where(static function (Builder $sub) use ($unitId): void {
            $sub->where(static function (Builder $p) use ($unitId): void {
                $p->where('homebase_type', Employee::HOMEBASE_TYPE_STUDY_PROGRAM)
                    ->where('homebase_id', $unitId);
            })->orWhere('homebase_program_id', $unitId);
        });
    }

    /**
     * Build a composite Home Base key string ("{homebase_type}:{homebase_id}").
     */
    public static function buildHomebaseKey(string $homebaseType, int $homebaseId): string
    {
        return sprintf('%s:%d', $homebaseType, $homebaseId);
    }

    /**
     * Parse a composite Home Base key string into a [homebase_type, homebase_id] tuple.
     *
     * @return array{0: ?string, 1: ?int}
     */
    public static function parseHomebaseKey(?string $homebaseKey): array
    {
        if (blank($homebaseKey) || ! str_contains((string) $homebaseKey, ':')) {
            return [null, null];
        }

        [$unitType, $rawId] = explode(':', (string) $homebaseKey, 2);

        if (! in_array($unitType, Employee::HOMEBASE_TYPES, true) || ! ctype_digit($rawId)) {
            return [null, null];
        }

        return [$unitType, (int) $rawId];
    }

    /**
     * Bulk update academic advisor quota and/or thesis advisor quota across selected employees inside a transaction.
     *
     * @param  Collection<int, Employee>  $employees
     */
    public function bulkSetQuota(
        Collection $employees,
        ?int $academicAdvisorQuota,
        ?int $thesisAdvisorQuota,
    ): int {
        $changes = [];

        if ($academicAdvisorQuota !== null) {
            $changes['academic_advisor_quota'] = max(0, $academicAdvisorQuota);
        }

        if ($thesisAdvisorQuota !== null) {
            $changes['thesis_advisor_quota'] = max(0, $thesisAdvisorQuota);
        }

        if ($changes === []) {
            return 0;
        }

        return DB::transaction(function () use ($employees, $changes): int {
            $count = 0;
            $causer = Auth::user();

            foreach ($employees as $employee) {
                $employee->fill($changes)->save();

                $logger = activity('academic')
                    ->performedOn($employee)
                    ->withProperties([
                        'action' => 'employee_bulk_set_quota',
                        'updated_fields' => $changes,
                    ]);

                if ($causer instanceof User) {
                    $logger->causedBy($causer);
                }

                $logger->log(sprintf('Updated advising quota for employee %s (%s)', (string) $employee->nip, (string) $employee->full_name));
                $count++;
            }

            return $count;
        });
    }

    /**
     * Bulk update active employee status across selected employees inside a transaction.
     *
     * @param  Collection<int, Employee>  $employees
     */
    public function bulkSetStatus(Collection $employees, int $employeeStatusId): int
    {
        $status = RefEmployeeActiveStatus::query()->findOrFail($employeeStatusId);

        return DB::transaction(function () use ($employees, $status): int {
            $count = 0;
            $causer = Auth::user();

            foreach ($employees as $employee) {
                $employee->fill([
                    'employee_status_id' => $status->getKey(),
                    'is_active' => ! (bool) $status->is_exit_status,
                ])->save();

                $logger = activity('academic')
                    ->performedOn($employee)
                    ->withProperties([
                        'action' => 'employee_bulk_set_status',
                        'employee_status_id' => $status->getKey(),
                        'employee_status_code' => $status->code,
                        'employee_status_name' => $status->name,
                    ]);

                if ($causer instanceof User) {
                    $logger->causedBy($causer);
                }

                $logger->log(sprintf(
                    'Updated status for employee %s (%s) to %s',
                    (string) $employee->nip,
                    (string) $employee->full_name,
                    (string) $status->code,
                ));
                $count++;
            }

            return $count;
        });
    }

    /**
     * Delete the employee's uploaded signature image from public disk and clear database metadata.
     */
    public function deleteSignatureFile(Employee $employee): void
    {
        $path = is_string($employee->signature_path) ? trim($employee->signature_path) : '';

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        $employee->forceFill([
            'signature_path' => null,
            'signature_original_filename' => null,
        ])->save();

        $employee->refresh();
    }

    /**
     * Build the dynamic institutional letterhead payload shared across employee print documents.
     *
     * @return array{
     *     logo_src: ?string,
     *     institution_name: string,
     *     address: string,
     *     contact_line: string,
     *     campus_city: string
     * }
     */
    public function buildLetterheadPayload(bool $forPdf = false): array
    {
        $profile = $this->universityProfileSyncService->resolveOrCreateProfile();
        $institutionName = trim((string) ($profile->name ?: $this->resolveFallbackInstitutionName()));
        $address = trim((string) ($profile->address ?: ($this->systemSettingService->get('university_address') ?? '')));
        $website = trim((string) ($profile->website ?: ''));
        $email = trim((string) ($profile->email ?: ($this->systemSettingService->get('university_email') ?? '')));
        $phone = trim((string) ($profile->phone ?: ''));

        $contactParts = array_values(array_filter([
            $website !== '' ? 'Website: '.$website : null,
            $email !== '' ? 'Email: '.$email : null,
            $phone !== '' ? 'Telp: '.$phone : null,
        ]));

        return [
            'logo_src' => $this->resolveCampusLogoSource($forPdf),
            'institution_name' => mb_strtoupper($institutionName),
            'address' => $address,
            'contact_line' => implode('  |  ', $contactParts),
            'campus_city' => $this->extractCampusCity($address),
        ];
    }

    /**
     * Guard against deleting an employee that is already referenced by academic records.
     *
     * @return array{can_delete: bool, reason: ?string}
     */
    public function checkDeletable(Employee $employee): array
    {
        $id = (int) $employee->getKey();

        if (Student::query()->withoutUnitScope()->where('advisor_lecturer_id', $id)->exists()) {
            return [
                'can_delete' => false,
                'reason' => __('academic.employees.delete_guards.advised_students'),
            ];
        }

        if (ClassLecturer::query()->where('lecturer_id', $id)->exists()) {
            return [
                'can_delete' => false,
                'reason' => __('academic.employees.delete_guards.class_assignments'),
            ];
        }

        if (
            FinalProject::query()
                ->where('first_supervisor_id', $id)
                ->orWhere('second_supervisor_id', $id)
                ->orWhere('first_examiner_id', $id)
                ->orWhere('second_examiner_id', $id)
                ->exists()
            || FinalProjectLog::query()->where('lecturer_id', $id)->exists()
        ) {
            return [
                'can_delete' => false,
                'reason' => __('academic.employees.delete_guards.final_projects'),
            ];
        }

        if (AcademicPeriod::query()->where('exam_chairperson_id', $id)->exists()) {
            return [
                'can_delete' => false,
                'reason' => __('academic.employees.delete_guards.academic_periods'),
            ];
        }

        return [
            'can_delete' => true,
            'reason' => null,
        ];
    }

    /**
     * Prepare a complete, logic-free ViewModel payload for the printable Cetak Biodata document
     * (HTML print view and DomPDF export) with zero Blade @php directives required.
     *
     * @return array{
     *     document_title: string,
     *     heading: string,
     *     filename: string,
     *     letterhead: array{
     *         logo_src: ?string,
     *         institution_name: string,
     *         address: string,
     *         contact_line: string
     *     },
     *     photo: array{
     *         has_photo: bool,
     *         src: ?string,
     *         initials: string,
     *         alt: string
     *     },
     *     rows: list<array{label: string, value: string}>,
     *     signature: array{
     *         city_date: string,
     *         ttd_label: string,
     *         signer_name: string
     *     },
     *     urls: array{
     *         pdf_download: string,
     *         back_to_detail: string
     *     },
     *     labels: array{
     *         toolbar_title: string,
     *         print: string,
     *         download_pdf: string,
     *         close: string
     *     }
     * }
     */
    public function buildBiodataPrintPayload(Employee $employee, bool $forPdf = false): array
    {
        $employee->loadMissing([
            'religion',
            'homebaseProgram',
            'employeeStatus',
            'employeeType',
            'functionalPosition',
            'rankGrade',
            'structuralPosition',
            'lastEducation',
        ]);

        $profile = $this->universityProfileSyncService->resolveOrCreateProfile();
        $institutionName = trim((string) ($profile->name ?: $this->resolveFallbackInstitutionName()));
        $address = trim((string) ($profile->address ?: ($this->systemSettingService->get('university_address') ?? '')));
        $website = trim((string) ($profile->website ?: ''));
        $email = trim((string) ($profile->email ?: ($this->systemSettingService->get('university_email') ?? '')));
        $phone = trim((string) ($profile->phone ?: ''));

        $contactParts = array_values(array_filter([
            $website !== '' ? 'Website: '.$website : null,
            $email !== '' ? 'Email: '.$email : null,
            $phone !== '' ? 'Telp: '.$phone : null,
        ]));

        $logoSrc = $this->resolveCampusLogoSource($forPdf);
        $photoSrc = $this->resolveEmployeePhotoSource($employee, $forPdf);

        $campusCity = $this->extractCampusCity($address);
        $formattedPrintDate = now()->locale('id')->translatedFormat('d F Y');
        $formattedBirthDate = $employee->birth_date !== null
            ? $employee->birth_date->locale('id')->translatedFormat('d F Y')
            : '-';

        $rankLabel = $employee->rankGrade !== null
            ? sprintf('%s - %s', $employee->rankGrade->rank_code, $employee->rankGrade->name)
            : '-';

        $lastEducationLabel = $employee->lastEducation !== null
            ? (filled($employee->lastEducation->code)
                ? sprintf('%s - %s', $employee->lastEducation->code, $employee->lastEducation->name)
                : (string) $employee->lastEducation->name)
            : '-';

        $rows = [
            ['label' => __('academic.employees.biodata_rows.nip'), 'value' => $this->valueOrDash($employee->nip)],
            ['label' => __('academic.employees.biodata_rows.nidn'), 'value' => $this->valueOrDash($employee->nidn)],
            ['label' => __('academic.employees.biodata_rows.name'), 'value' => $this->valueOrDash($employee->full_name)],
            ['label' => __('academic.employees.biodata_rows.front_title'), 'value' => $this->valueOrDash($employee->front_title)],
            ['label' => __('academic.employees.biodata_rows.back_title'), 'value' => $this->valueOrDash($employee->back_title)],
            ['label' => __('academic.employees.biodata_rows.gender'), 'value' => $this->valueOrDash($employee->gender_label)],
            ['label' => __('academic.employees.biodata_rows.birth_place'), 'value' => $this->valueOrDash($employee->birth_place)],
            ['label' => __('academic.employees.biodata_rows.birth_date'), 'value' => $formattedBirthDate],
            ['label' => __('academic.employees.biodata_rows.religion'), 'value' => $this->valueOrDash($employee->religion?->name)],
            ['label' => __('academic.employees.biodata_rows.home_address'), 'value' => $this->valueOrDash($employee->home_address)],
            ['label' => __('academic.employees.biodata_rows.phone'), 'value' => $this->valueOrDash($employee->primary_phone)],
            ['label' => __('academic.employees.biodata_rows.campus_email'), 'value' => $this->valueOrDash($employee->campus_email)],
            ['label' => __('academic.employees.biodata_rows.personal_email'), 'value' => $this->valueOrDash($employee->personal_email)],
            ['label' => __('academic.employees.biodata_rows.homebase'), 'value' => $this->valueOrDash($employee->homebase_label)],
            ['label' => __('academic.employees.biodata_rows.employee_type'), 'value' => $this->valueOrDash($employee->employeeType?->name)],
            ['label' => __('academic.employees.biodata_rows.rank_grade'), 'value' => $rankLabel],
            ['label' => __('academic.employees.biodata_rows.functional_position'), 'value' => $this->valueOrDash($employee->functionalPosition?->name)],
            ['label' => __('academic.employees.biodata_rows.structural_position'), 'value' => $this->valueOrDash($employee->structuralPosition?->name)],
            ['label' => __('academic.employees.biodata_rows.last_education'), 'value' => $lastEducationLabel],
            ['label' => __('academic.employees.biodata_rows.alma_mater_university'), 'value' => $this->valueOrDash($employee->alma_mater_university)],
            ['label' => __('academic.employees.biodata_rows.field_of_study'), 'value' => $this->valueOrDash($employee->field_of_study)],
        ];

        $safeSlug = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($employee->nip ?: $employee->getKey())) ?: 'pegawai';

        return [
            'document_title' => sprintf('%s — %s', __('academic.employees.biodata_title'), $employee->full_name_with_titles),
            'heading' => __('academic.employees.biodata_title'),
            'filename' => sprintf('biodata-pegawai-%s.pdf', strtolower(trim($safeSlug, '-'))),
            'letterhead' => [
                'logo_src' => $logoSrc,
                'institution_name' => mb_strtoupper($institutionName),
                'address' => $address,
                'contact_line' => implode('  |  ', $contactParts),
            ],
            'photo' => [
                'has_photo' => $photoSrc !== null,
                'src' => $photoSrc,
                'initials' => $employee->initials,
                'alt' => $employee->full_name_with_titles,
            ],
            'rows' => $rows,
            'signature' => [
                'city_date' => sprintf('%s, %s', $campusCity, $formattedPrintDate),
                'ttd_label' => __('academic.employees.biodata_ttd'),
                'signer_name' => $employee->full_name_with_titles,
            ],
            'urls' => [
                'pdf_download' => route('academic.employees.biodata', ['employee' => $employee->getKey(), 'format' => 'pdf']),
                'back_to_detail' => url('/academic/list-pegawai/'.$employee->getKey()),
            ],
            'labels' => [
                'toolbar_title' => sprintf('%s — %s', __('academic.employees.biodata_title'), $employee->full_name_with_titles),
                'print' => __('academic.employees.actions.print_now'),
                'download_pdf' => __('academic.employees.actions.download_pdf'),
                'close' => __('academic.employees.actions.close'),
            ],
        ];
    }

    /**
     * Resolve fallback institution name from CampusSettings or app config.
     */
    private function resolveFallbackInstitutionName(): string
    {
        try {
            return (string) (app(CampusSettings::class)->institution_name ?: config('app.name', 'SIAKAD Core'));
        } catch (Throwable) {
            return (string) config('app.name', 'SIAKAD Core');
        }
    }

    /**
     * Resolve the campus logo source as a public URL (HTML) or base64 data URI (DomPDF).
     */
    private function resolveCampusLogoSource(bool $asDataUri): ?string
    {
        $logoPath = null;

        try {
            $logoPath = app(CampusSettings::class)->logo_path;
        } catch (Throwable) {
            $logoPath = null;
        }

        if (blank($logoPath)) {
            return null;
        }

        return $this->resolvePublicStorageImage((string) $logoPath, $asDataUri);
    }

    /**
     * Resolve the employee portrait photo source as a public URL (HTML) or base64 data URI (DomPDF).
     */
    private function resolveEmployeePhotoSource(Employee $employee, bool $asDataUri): ?string
    {
        if (blank($employee->photo_path)) {
            return null;
        }

        return $this->resolvePublicStorageImage((string) $employee->photo_path, $asDataUri);
    }

    /**
     * Convert a public disk image path into a safe URL or base64 data URI for DomPDF rendering.
     */
    private function resolvePublicStorageImage(string $relativePath, bool $asDataUri): ?string
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($relativePath)) {
            return null;
        }

        if (! $asDataUri) {
            return $disk->url($relativePath);
        }

        $absolutePath = $disk->path($relativePath);
        $contents = @file_get_contents($absolutePath);

        if ($contents === false) {
            return null;
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/png',
        };

        return sprintf('data:%s;base64,%s', $mime, base64_encode($contents));
    }

    /**
     * Extract a clean campus city name from the university address or system settings.
     */
    private function extractCampusCity(string $address): string
    {
        $configuredCity = $this->systemSettingService->get('university_city');

        if (is_string($configuredCity) && trim($configuredCity) !== '') {
            return trim($configuredCity);
        }

        if ($address !== '') {
            $segments = array_values(array_filter(array_map('trim', explode(',', $address))));
            $last = end($segments);

            if (is_string($last) && $last !== '') {
                $clean = trim(preg_replace('/\b\d{5}\b/', '', $last) ?? $last);

                if ($clean !== '') {
                    return $clean;
                }
            }
        }

        return 'Jakarta';
    }

    /**
     * Return a trimmed string value or a crisp dash placeholder when blank.
     */
    private function valueOrDash(mixed $value): string
    {
        $str = is_scalar($value) ? trim((string) $value) : '';

        return $str !== '' ? $str : '-';
    }
}
