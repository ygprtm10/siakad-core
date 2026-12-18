<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\LetterRequest;
use App\Models\Academic\LetterTemplate;
use App\Models\Academic\LetterTemplateNumbering;
use App\Models\Academic\Student;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Domain service for SIM Akademik Portal > Pengajuan Surat:
 * resolves unit-hierarchy correspondence templates, handles transactional letter numbering
 * via Setting > Setting Persuratan rules, executes request status transitions, and builds
 * logic-free A4 printable ViewModels for rep-persuratan.
 */
class LetterRequestService
{
    public function __construct(
        private readonly LetterTemplateService $letterTemplateService,
        private readonly ReportTemplateService $reportTemplateService,
        private readonly UniversityProfileSyncService $universityProfileSyncService,
    ) {}

    /**
     * Resolve the highest-priority active LetterTemplate applicable to the given unit hierarchy
     * (exact unit -> parent faculty when study_program -> university fallback).
     */
    public function resolveTemplateForUnit(
        string $unitType,
        int $unitId,
        ?string $pageFile = null,
    ): ?LetterTemplate {
        $hierarchy = $this->resolveUnitHierarchy($unitType, $unitId);

        foreach ($hierarchy as [$candidateType, $candidateId]) {
            $template = LetterTemplate::query()
                ->where('is_active', true)
                ->where('unit_type', $candidateType)
                ->where('unit_id', $candidateId)
                ->when(
                    filled($pageFile),
                    static fn (Builder $query): Builder => $query->where('page_file', $pageFile),
                )
                ->orderBy('id')
                ->first();

            if ($template instanceof LetterTemplate) {
                return $template;
            }
        }

        return null;
    }

    /**
     * Return all active letter templates applicable to an applicant's unit hierarchy,
     * ordered from most specific unit (study_program -> faculty -> university) upward.
     *
     * @return Collection<int, LetterTemplate>
     */
    public function getAvailableTemplatesForApplicant(?string $unitType, ?int $unitId): Collection
    {
        if (blank($unitType) || $unitId === null || $unitId <= 0) {
            return collect();
        }

        $hierarchy = $this->resolveUnitHierarchy($unitType, $unitId);

        if ($hierarchy === []) {
            return collect();
        }

        $templates = LetterTemplate::query()
            ->where('is_active', true)
            ->where(static function (Builder $query) use ($hierarchy): void {
                foreach ($hierarchy as $index => [$candidateType, $candidateId]) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $query->{$method}(static function (Builder $subQuery) use ($candidateType, $candidateId): void {
                        $subQuery->where('unit_type', $candidateType)
                            ->where('unit_id', $candidateId);
                    });
                }
            })
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $priorityMap = [];
        foreach ($hierarchy as $index => [$candidateType, $candidateId]) {
            $priorityMap[LetterTemplateService::buildUnitKey($candidateType, $candidateId)] = $index;
        }

        return $templates
            ->sortBy(static function (LetterTemplate $template) use ($priorityMap): string {
                $unitKey = LetterTemplateService::buildUnitKey((string) $template->unit_type, (int) $template->unit_id);
                $rank = $priorityMap[$unitKey] ?? 99;

                return sprintf('%02d-%s-%06d', $rank, mb_strtolower((string) $template->name), (int) $template->getKey());
            })
            ->values();
    }

    /**
     * Resolve an applicant's work unit tuple, human-readable label, and identity snapshot.
     *
     * @return array{
     *     unit_type: ?string,
     *     unit_id: ?int,
     *     unit_label: string,
     *     applicant_code: ?string,
     *     applicant_name: ?string
     * }
     */
    public function resolveApplicantUnit(
        string $applicantRole,
        ?int $studentId = null,
        ?int $employeeId = null,
    ): array {
        $empty = [
            'unit_type' => null,
            'unit_id' => null,
            'unit_label' => '-',
            'applicant_code' => null,
            'applicant_name' => null,
        ];

        if ($applicantRole === LetterRequest::ROLE_STUDENT && $studentId !== null && $studentId > 0) {
            $student = Student::query()
                ->withoutUnitScope()
                ->with('studyProgram')
                ->find($studentId);

            if (! $student instanceof Student) {
                return $empty;
            }

            if ($student->study_program_id !== null) {
                $unitType = LetterTemplate::UNIT_TYPE_STUDY_PROGRAM;
                $unitId = (int) $student->study_program_id;
            } else {
                $university = $this->universityProfileSyncService->resolveOrCreateProfile();
                $unitType = LetterTemplate::UNIT_TYPE_UNIVERSITY;
                $unitId = (int) $university->getKey();
            }

            return [
                'unit_type' => $unitType,
                'unit_id' => $unitId,
                'unit_label' => $this->letterTemplateService->resolveUnitLabel($unitType, $unitId),
                'applicant_code' => filled($student->nim) ? (string) $student->nim : null,
                'applicant_name' => filled($student->full_name) ? (string) $student->full_name : null,
            ];
        }

        if ($applicantRole === LetterRequest::ROLE_LECTURER && $employeeId !== null && $employeeId > 0) {
            $employee = Employee::query()
                ->withoutUnitScope()
                ->with('homebaseProgram')
                ->find($employeeId);

            if (! $employee instanceof Employee) {
                return $empty;
            }

            $unitType = null;
            $unitId = null;

            if (filled($employee->homebase_type) && $employee->homebase_id !== null) {
                $unitType = (string) $employee->homebase_type;
                $unitId = (int) $employee->homebase_id;
            } elseif ($employee->homebase_program_id !== null) {
                $unitType = LetterTemplate::UNIT_TYPE_STUDY_PROGRAM;
                $unitId = (int) $employee->homebase_program_id;
            } else {
                $university = $this->universityProfileSyncService->resolveOrCreateProfile();
                $unitType = LetterTemplate::UNIT_TYPE_UNIVERSITY;
                $unitId = (int) $university->getKey();
            }

            $code = filled($employee->nip)
                ? (string) $employee->nip
                : (filled($employee->nidn) ? (string) $employee->nidn : null);

            return [
                'unit_type' => $unitType,
                'unit_id' => $unitId,
                'unit_label' => $this->letterTemplateService->resolveUnitLabel($unitType, $unitId),
                'applicant_code' => $code,
                'applicant_name' => filled($employee->full_name_with_titles) ? (string) $employee->full_name_with_titles : null,
            ];
        }

        return $empty;
    }

    /**
     * Resolve all (unit_type, unit_id) pairs that match a hierarchical work-unit filter selection,
     * including descendant faculties and study programs when a parent unit is selected.
     *
     * @return list<array{0: string, 1: int}>
     */
    public function getMatchingUnitFilterTuples(string $unitKey): array
    {
        [$unitType, $unitId] = LetterTemplateService::parseUnitKey($unitKey);

        if ($unitType === null || $unitId === null) {
            return [];
        }

        if ($unitType === LetterTemplate::UNIT_TYPE_STUDY_PROGRAM) {
            return [[LetterTemplate::UNIT_TYPE_STUDY_PROGRAM, $unitId]];
        }

        if ($unitType === LetterTemplate::UNIT_TYPE_FACULTY) {
            $tuples = [[LetterTemplate::UNIT_TYPE_FACULTY, $unitId]];
            $programIds = StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $unitId)
                ->pluck('id');

            foreach ($programIds as $programId) {
                $tuples[] = [LetterTemplate::UNIT_TYPE_STUDY_PROGRAM, (int) $programId];
            }

            return $tuples;
        }

        // University selection matches the university plus all faculties and study programs under it.
        $tuples = [[LetterTemplate::UNIT_TYPE_UNIVERSITY, $unitId]];

        foreach (Faculty::query()->pluck('id') as $facultyId) {
            $tuples[] = [LetterTemplate::UNIT_TYPE_FACULTY, (int) $facultyId];
        }

        foreach (StudyProgram::query()->withoutUnitScope()->pluck('id') as $programId) {
            $tuples[] = [LetterTemplate::UNIT_TYPE_STUDY_PROGRAM, (int) $programId];
        }

        return $tuples;
    }

    /**
     * Inspect the effective numbering rule for a LetterRequest without mutating sequence state.
     *
     * @return array{
     *     mode: string,
     *     template: ?LetterTemplate,
     *     rule: ?LetterTemplateNumbering,
     *     number_format: ?string,
     *     preview_number: ?string
     * }
     */
    public function resolveValidationNumberingContext(LetterRequest $record, ?CarbonInterface $date = null): array
    {
        $template = $record->letterTemplate;

        if (! $template instanceof LetterTemplate) {
            $template = $this->resolveTemplateForUnit(
                (string) $record->unit_type,
                (int) $record->unit_id,
                $record->letter_type,
            );
        }

        if (! $template instanceof LetterTemplate) {
            return [
                'mode' => LetterTemplateNumbering::TYPE_MANUAL,
                'template' => null,
                'rule' => null,
                'number_format' => null,
                'preview_number' => null,
            ];
        }

        $targetDate = $date ?? now();
        $rule = $this->letterTemplateService->resolveActiveNumbering($template, $targetDate);

        if (! $rule instanceof LetterTemplateNumbering || ! $rule->isAutomatic() || blank($rule->number_format)) {
            return [
                'mode' => LetterTemplateNumbering::TYPE_MANUAL,
                'template' => $template,
                'rule' => $rule,
                'number_format' => $rule?->number_format,
                'preview_number' => null,
            ];
        }

        return [
            'mode' => LetterTemplateNumbering::TYPE_AUTO,
            'template' => $template,
            'rule' => $rule,
            'number_format' => (string) $rule->number_format,
            'preview_number' => $this->letterTemplateService->formatNumberPreview($rule, $targetDate),
        ];
    }

    /**
     * Atomically allocate the next sequential letter number for an active auto-numbering rule
     * inside DB::transaction() with lockForUpdate(), or indicate manual mode when applicable.
     *
     * @return array{mode: string, number: ?string}
     */
    public function generateNextNumber(LetterTemplate $template, ?CarbonInterface $date = null): array
    {
        $targetDate = $date ?? now();

        return DB::transaction(function () use ($template, $targetDate): array {
            $rule = LetterTemplateNumbering::query()
                ->where('letter_template_id', (int) $template->getKey())
                ->whereDate('start_date', '<=', $targetDate->toDateString())
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $rule instanceof LetterTemplateNumbering || ! $rule->isAutomatic() || blank($rule->number_format)) {
                return [
                    'mode' => LetterTemplateNumbering::TYPE_MANUAL,
                    'number' => null,
                ];
            }

            $nextSequence = (int) $rule->last_sequence + 1;
            $rule->forceFill(['last_sequence' => $nextSequence])->save();

            $formattedSequence = str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
            $rendered = $this->reportTemplateService->renderPlaceholders(
                (string) $rule->number_format,
                [
                    'no_surat' => $formattedSequence,
                    'bulan_romawi' => $this->reportTemplateService->monthToRoman((int) $targetDate->format('n')),
                    'bulan_biasa' => $targetDate->format('m'),
                    'tahun_surat' => $targetDate->format('Y'),
                    'date' => $targetDate,
                ],
            );

            return [
                'mode' => LetterTemplateNumbering::TYPE_AUTO,
                'number' => html_entity_decode($rendered, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            ];
        });
    }

    /**
     * Validate a processing letter request and persist its generated or manual letter number
     * while keeping status = 'processing' so staff can print and later mark it completed.
     */
    public function validateAndAssignNumber(
        LetterRequest $record,
        ?string $manualLetterNumber = null,
        ?int $validatorUserId = null,
    ): LetterRequest {
        return DB::transaction(function () use ($record, $manualLetterNumber, $validatorUserId): LetterRequest {
            $locked = LetterRequest::query()
                ->whereKey($record->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $template = $locked->letterTemplate
                ?? $this->resolveTemplateForUnit(
                    (string) $locked->unit_type,
                    (int) $locked->unit_id,
                    $locked->letter_type,
                );

            $assignedNumber = null;

            if ($template instanceof LetterTemplate) {
                $generated = $this->generateNextNumber($template, now());

                if ($generated['mode'] === LetterTemplateNumbering::TYPE_AUTO && filled($generated['number'])) {
                    $assignedNumber = (string) $generated['number'];
                }
            }

            if ($assignedNumber === null) {
                $trimmed = trim((string) ($manualLetterNumber ?? ''));

                if ($trimmed === '') {
                    throw ValidationException::withMessages([
                        'letter_number' => __('academic.letter_requests.validation.letter_number_required'),
                    ]);
                }

                $assignedNumber = $trimmed;
            }

            $locked->forceFill([
                'letter_template_id' => $locked->letter_template_id ?? ($template instanceof LetterTemplate ? (int) $template->getKey() : null),
                'letter_number' => $assignedNumber,
                'is_validated' => true,
                'validated_at' => now(),
                'validated_by' => $validatorUserId,
                'status' => LetterRequest::STATUS_PROCESSING,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Reject a pending letter request with optional admin notes.
     */
    public function rejectRequest(LetterRequest $record, ?string $adminNotes = null): LetterRequest
    {
        return DB::transaction(static function () use ($record, $adminNotes): LetterRequest {
            $locked = LetterRequest::query()
                ->whereKey($record->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $trimmedNotes = trim((string) ($adminNotes ?? ''));

            $locked->forceFill([
                'status' => LetterRequest::STATUS_REJECTED,
                'admin_notes' => $trimmedNotes !== '' ? $trimmedNotes : $locked->admin_notes,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Transition a validated letter request to completed status.
     */
    public function markCompleted(LetterRequest $record): LetterRequest
    {
        return DB::transaction(static function () use ($record): LetterRequest {
            $locked = LetterRequest::query()
                ->whereKey($record->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->forceFill([
                'status' => LetterRequest::STATUS_COMPLETED,
                'completed_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Build a complete logic-free ViewModel payload for the printable A4 letter (rep-persuratan).
     *
     * @return array<string, mixed>
     */
    public function buildPrintDocument(LetterRequest $record): array
    {
        $record->loadMissing([
            'academicPeriod',
            'letterTemplate',
            'student.studyProgram.faculty',
            'employee.homebaseProgram.faculty',
        ]);

        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $campus = $this->resolveLetterheadContext($university);

        $studyProgram = null;
        $faculty = null;

        if ($record->unit_type === LetterTemplate::UNIT_TYPE_STUDY_PROGRAM) {
            $studyProgram = StudyProgram::query()
                ->withoutUnitScope()
                ->with('faculty')
                ->find((int) $record->unit_id);
            $faculty = $studyProgram?->faculty;
        } elseif ($record->unit_type === LetterTemplate::UNIT_TYPE_FACULTY) {
            $faculty = Faculty::query()->find((int) $record->unit_id);
        }

        if ($record->student instanceof Student && $record->student->studyProgram instanceof StudyProgram) {
            $studyProgram ??= $record->student->studyProgram;
            $faculty ??= $record->student->studyProgram->faculty;
        }

        if ($record->employee instanceof Employee && $record->employee->homebaseProgram instanceof StudyProgram) {
            $studyProgram ??= $record->employee->homebaseProgram;
            $faculty ??= $record->employee->homebaseProgram->faculty;
        }

        $signatory = $this->resolveSignatory($university, $faculty, $campus);
        $issueDate = ($record->validated_at ?? $record->submitted_at ?? now())
            ->copy()
            ->locale('id');

        $cityName = $this->extractCampusCity($campus['address']);
        $periodName = $record->academicPeriod instanceof AcademicPeriod
            ? (string) $record->academicPeriod->name
            : '-';

        $universityName = (string) $campus['university_name'];
        $facultyName = $faculty instanceof Faculty ? (string) $faculty->name : null;
        $programName = $studyProgram instanceof StudyProgram ? (string) $studyProgram->name : null;
        $programFormattedName = $studyProgram instanceof StudyProgram ? $studyProgram->formatted_name : null;

        $isStudent = $record->applicant_role === LetterRequest::ROLE_STUDENT;

        if ($isStudent) {
            $student = $record->student;
            $birthInfo = $this->formatBirthPlaceAndDate($student?->birth_place, $student?->birth_date);

            $biodataRows = [
                ['label' => __('academic.letter_requests.print.fields.name'), 'value' => $record->applicant_name_display],
                ['label' => __('academic.letter_requests.print.fields.nim'), 'value' => $record->applicant_code_display],
                ['label' => __('academic.letter_requests.print.fields.birth_place_date'), 'value' => $birthInfo],
                ['label' => __('academic.letter_requests.print.fields.faculty'), 'value' => $facultyName ?? '-'],
                ['label' => __('academic.letter_requests.print.fields.study_program'), 'value' => $programFormattedName ?? $record->unit_label],
            ];

            $heading = __('academic.letter_requests.print.heading_active_student');
            $openingParagraph = __('academic.letter_requests.print.opening_student', [
                'official' => $signatory['opening_title'],
            ]);

            $bodyInstitution = trim(implode(' ', array_filter([
                $universityName,
                $facultyName,
            ])));

            $bodyParagraph = __('academic.letter_requests.print.body_student', [
                'institution' => $bodyInstitution !== '' ? $bodyInstitution : $universityName,
                'program' => $programName ?? ($programFormattedName ?? $record->unit_label),
                'period' => $periodName,
            ]);
        } else {
            $employee = $record->employee;
            $birthInfo = $this->formatBirthPlaceAndDate($employee?->birth_place, $employee?->birth_date);

            $biodataRows = [
                ['label' => __('academic.letter_requests.print.fields.name'), 'value' => $record->applicant_name_display],
                ['label' => __('academic.letter_requests.print.fields.nip'), 'value' => $record->applicant_code_display],
                ['label' => __('academic.letter_requests.print.fields.birth_place_date'), 'value' => $birthInfo],
                ['label' => __('academic.letter_requests.print.fields.unit'), 'value' => $record->unit_label],
            ];

            $heading = mb_strtoupper($record->letter_type_label);
            $openingParagraph = __('academic.letter_requests.print.opening_lecturer', [
                'official' => $signatory['opening_title'],
            ]);
            $bodyParagraph = __('academic.letter_requests.print.body_lecturer', [
                'institution' => $universityName,
                'unit' => $record->unit_label,
                'period' => $periodName,
            ]);
        }

        return [
            'document_title' => sprintf('%s - %s', $heading, $record->applicant_name_display),
            'letterhead' => [
                'logo_data_uri' => $campus['logo_data_uri'],
                'faculty_name' => $facultyName !== null ? mb_strtoupper($facultyName) : null,
                'university_name' => mb_strtoupper($universityName),
                'decree_line' => $campus['decree_line'],
                'address' => $campus['address'],
                'contact_line' => $campus['contact_line'],
            ],
            'letter' => [
                'heading' => $heading,
                'number_label' => __('academic.letter_requests.print.number_label'),
                'number' => filled($record->letter_number) ? (string) $record->letter_number : '-',
                'opening' => $openingParagraph,
                'biodata_rows' => $biodataRows,
                'body' => $bodyParagraph,
                'closing' => __('academic.letter_requests.print.closing'),
            ],
            'signatory' => [
                'city_date' => sprintf('%s, %s', $cityName, $issueDate->translatedFormat('j F Y')),
                'role_title' => $signatory['block_title'],
                'signature_data_uri' => $signatory['signature_data_uri'],
                'name' => $signatory['name'],
                'id_line' => $signatory['id_line'],
            ],
        ];
    }

    /**
     * Resolve the ordered unit hierarchy tuples from specific to general.
     *
     * @return list<array{0: string, 1: int}>
     */
    private function resolveUnitHierarchy(string $unitType, int $unitId): array
    {
        $tuples = [[$unitType, $unitId]];

        if ($unitType === LetterTemplate::UNIT_TYPE_STUDY_PROGRAM) {
            $program = StudyProgram::query()
                ->withoutUnitScope()
                ->find($unitId);

            if ($program instanceof StudyProgram && $program->faculty_id !== null) {
                $tuples[] = [LetterTemplate::UNIT_TYPE_FACULTY, (int) $program->faculty_id];
            }
        }

        if ($unitType !== LetterTemplate::UNIT_TYPE_UNIVERSITY) {
            $university = $this->universityProfileSyncService->resolveOrCreateProfile();
            $tuples[] = [LetterTemplate::UNIT_TYPE_UNIVERSITY, (int) $university->getKey()];
        }

        return $tuples;
    }

    /**
     * Resolve letterhead metadata from UniversityProfile and CampusSettings without broken images.
     *
     * @return array{
     *     university_name: string,
     *     decree_line: ?string,
     *     address: ?string,
     *     contact_line: ?string,
     *     logo_data_uri: ?string,
     *     signatory_name: ?string,
     *     signatory_title: ?string,
     *     signatory_id_number: ?string
     * }
     */
    private function resolveLetterheadContext(UniversityProfile $university): array
    {
        $universityName = (string) $university->name;
        $address = $university->address;
        $phone = $university->phone;
        $email = $university->email;
        $website = $university->website;
        $logoDataUri = null;
        $signatoryName = $university->rector_name;
        $signatoryTitle = __('academic.letter_requests.print.default_rector_title');
        $signatoryIdNumber = null;

        try {
            $campus = app(CampusSettings::class);
            if (filled($campus->institution_name)) {
                $universityName = (string) $campus->institution_name;
            }
            $address = filled($address) ? $address : ($campus->address ?: null);
            $phone = filled($phone) ? $phone : ($campus->phone ?: null);
            $email = filled($email) ? $email : ($campus->email ?: null);
            $website = filled($website) ? $website : ($campus->website ?: null);
            $signatoryName = filled($signatoryName) ? $signatoryName : ($campus->signatory_name ?: null);
            $signatoryTitle = filled($campus->signatory_title) ? (string) $campus->signatory_title : $signatoryTitle;
            $signatoryIdNumber = filled($campus->signatory_id_number) ? (string) $campus->signatory_id_number : null;

            $logoDataUri = $this->encodePublicDiskImage($campus->logo_path);
        } catch (Throwable) {
            // Fall back cleanly to UniversityProfile data when Spatie settings are unavailable.
        }

        $decreeParts = [];
        if (filled($university->establishment_decree_number)) {
            $decreeText = __('academic.letter_requests.print.decree_prefix').' '.$university->establishment_decree_number;
            if ($university->establishment_decree_date !== null) {
                $decreeText .= ' ('.$university->establishment_decree_date->copy()->locale('id')->translatedFormat('j F Y').')';
            }
            $decreeParts[] = $decreeText;
        }

        $contactParts = array_filter([
            filled($phone) ? 'Telp. '.$phone : null,
            filled($email) ? 'Email: '.$email : null,
            filled($website) ? 'Website: '.$website : null,
        ]);

        return [
            'university_name' => $universityName,
            'decree_line' => $decreeParts !== [] ? implode(' | ', $decreeParts) : null,
            'address' => filled($address) ? (string) $address : null,
            'contact_line' => $contactParts !== [] ? implode(' | ', $contactParts) : null,
            'logo_data_uri' => $logoDataUri,
            'signatory_name' => filled($signatoryName) ? (string) $signatoryName : null,
            'signatory_title' => $signatoryTitle,
            'signatory_id_number' => $signatoryIdNumber,
        ];
    }

    /**
     * Resolve Dean / Rector signatory metadata and optional employee signature image.
     *
     * @param  array<string, mixed>  $campus
     * @return array{
     *     opening_title: string,
     *     block_title: string,
     *     name: string,
     *     id_line: ?string,
     *     signature_data_uri: ?string
     * }
     */
    private function resolveSignatory(
        UniversityProfile $university,
        ?Faculty $faculty,
        array $campus,
    ): array {
        $isFacultyScoped = $faculty instanceof Faculty;
        $rawName = $isFacultyScoped && filled($faculty->dean_name)
            ? (string) $faculty->dean_name
            : (filled($university->rector_name)
                ? (string) $university->rector_name
                : (filled($campus['signatory_name']) ? (string) $campus['signatory_name'] : ''));

        $matchedEmployee = $this->findEmployeeByOfficialName($rawName);

        $openingTitle = $isFacultyScoped
            ? __('academic.letter_requests.print.dean_of_faculty', ['faculty' => $faculty->name])
            : __('academic.letter_requests.print.rector_of_university', ['university' => $campus['university_name']]);

        $blockTitle = $isFacultyScoped
            ? __('academic.letter_requests.print.default_dean_title')
            : __('academic.letter_requests.print.default_rector_title');

        if ($rawName === '') {
            $blockTitle = __('academic.letter_requests.print.fallback_official_title');
            $rawName = __('academic.letter_requests.print.fallback_official_name');
        }

        $idLine = null;
        $signatureDataUri = null;

        if ($matchedEmployee instanceof Employee) {
            if (filled($matchedEmployee->nuptk)) {
                $idLine = 'NUPTK. '.$matchedEmployee->nuptk;
            } elseif (filled($matchedEmployee->nidn)) {
                $idLine = 'NIDN. '.$matchedEmployee->nidn;
            } elseif (filled($matchedEmployee->nip)) {
                $idLine = 'NIP. '.$matchedEmployee->nip;
            }

            $signatureDataUri = $this->encodePublicDiskImage($matchedEmployee->signature_path);
        } elseif (! $isFacultyScoped && filled($campus['signatory_id_number'])) {
            $idLine = 'NIDN/NIP. '.$campus['signatory_id_number'];
        }

        return [
            'opening_title' => $openingTitle,
            'block_title' => $blockTitle,
            'name' => $rawName,
            'id_line' => $idLine,
            'signature_data_uri' => $signatureDataUri,
        ];
    }

    /**
     * Match an employee record dynamically from an official's display name (ignoring titles).
     */
    private function findEmployeeByOfficialName(string $officialName): ?Employee
    {
        $trimmed = trim($officialName);

        if ($trimmed === '' || ! Schema::hasTable('academic_lecturers')) {
            return null;
        }

        $coreName = trim(explode(',', $trimmed)[0]);
        $coreName = trim((string) preg_replace('/^(Prof\.|Dr\.|Drs\.|Dra\.|Ir\.|H\.|Hj\.)\s*/i', '', $coreName));

        if ($coreName === '') {
            return null;
        }

        return Employee::query()
            ->withoutUnitScope()
            ->where(static function (Builder $query) use ($trimmed, $coreName): void {
                $query->where('full_name', $trimmed)
                    ->orWhere('full_name', $coreName)
                    ->orWhere('full_name', 'like', '%'.$coreName.'%');
            })
            ->orderBy('id')
            ->first();
    }

    /**
     * Encode an existing public-disk image into a DomPDF-safe base64 data URI, or return null.
     */
    private function encodePublicDiskImage(?string $path): ?string
    {
        $normalized = Employee::normalizePublicStoragePath($path);

        if ($normalized === null || ! Storage::disk('public')->exists($normalized)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($normalized);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($normalized) ?: 'image/png';

        return sprintf('data:%s;base64,%s', $mime, base64_encode($bytes));
    }

    /**
     * Format a birth place and date cleanly in Indonesian full date format.
     */
    private function formatBirthPlaceAndDate(?string $birthPlace, ?CarbonInterface $birthDate): string
    {
        $place = trim((string) ($birthPlace ?? ''));
        $dateText = $birthDate !== null
            ? $birthDate->copy()->locale('id')->translatedFormat('j F Y')
            : '';

        if ($place !== '' && $dateText !== '') {
            return sprintf('%s, %s', $place, $dateText);
        }

        if ($place !== '') {
            return $place;
        }

        return $dateText !== '' ? $dateText : '-';
    }

    /**
     * Extract a clean campus city name from the institutional address, with safe fallback.
     */
    private function extractCampusCity(?string $address): string
    {
        $raw = trim((string) ($address ?? ''));

        if ($raw === '') {
            return __('academic.letter_requests.print.fallback_city');
        }

        $segments = array_values(array_filter(array_map(
            static fn (string $part): string => trim($part),
            explode(',', $raw),
        )));

        foreach ($segments as $segment) {
            if (preg_match('/^(Kab\.|Kabupaten|Kota)\s+(.+)$/i', $segment, $matches) === 1) {
                return trim($matches[2]);
            }
        }

        if (count($segments) >= 2) {
            return $segments[count($segments) - 2];
        }

        return $segments[0] ?? __('academic.letter_requests.print.fallback_city');
    }
}
