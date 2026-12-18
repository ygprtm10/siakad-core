<?php

namespace App\Services\Academic;

use App\Models\Academic\LetterTemplate;
use App\Models\Academic\LetterTemplateNumbering;
use App\Models\Academic\Student;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefDepartment;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Business service for SIM Akademik Setting > Setting Persuratan:
 * resolves date-effective numbering rules, formats number previews, builds the grouped
 * SEVIMA variable catalog, resolves dynamic work-unit options/labels, and prepares
 * logic-free ViewModels for template preview and downloads.
 */
class LetterTemplateService
{
    public function __construct(
        private readonly ReportTemplateService $reportTemplateService,
        private readonly UniversityProfileSyncService $universityProfileSyncService,
    ) {}

    /**
     * Resolve the active numbering rule for the given template as of the target date
     * (latest start_date <= asOf, breaking ties by highest id).
     */
    public function resolveActiveNumbering(
        LetterTemplate $template,
        ?CarbonInterface $asOf = null,
    ): ?LetterTemplateNumbering {
        $targetDate = ($asOf ?? today())->toDateString();

        return $template->numberings()
            ->whereDate('start_date', '<=', $targetDate)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Format a live letter number preview using supported placeholder tokens
     * ({{no_surat}}, {{bulan_romawi}}, {{bulan_biasa}}, {{tahun_surat}}).
     */
    public function formatNumberPreview(
        ?LetterTemplateNumbering $rule,
        ?CarbonInterface $date = null,
    ): ?string {
        if (! $rule instanceof LetterTemplateNumbering || ! $rule->isAutomatic() || blank($rule->number_format)) {
            return null;
        }

        $targetDate = $date ?? now();
        $nextSequence = str_pad((string) ((int) $rule->last_sequence + 1), 3, '0', STR_PAD_LEFT);

        $rendered = $this->reportTemplateService->renderPlaceholders(
            (string) $rule->number_format,
            [
                'no_surat' => $nextSequence,
                'bulan_romawi' => $this->reportTemplateService->monthToRoman((int) $targetDate->format('n')),
                'bulan_biasa' => $targetDate->format('m'),
                'tahun_surat' => $targetDate->format('Y'),
                'date' => $targetDate,
            ],
        );

        return html_entity_decode($rendered, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Return the structured SEVIMA correspondence variable catalog grouped by category
     * plus the Pejabat (Officials) matrix.
     *
     * @return array{
     *     groups: list<array{
     *         key: string,
     *         title: string,
     *         variables: list<array{token: string, description: string}>
     *     }>,
     *     officials: array{
     *         title: string,
     *         columns: list<array{key: string, label: string}>,
     *         rows: list<array{role_key: string, role_label: string, tokens: array<string, string>}>
     *     }
     * }
     */
    public function getVariableCatalog(): array
    {
        $officialAttributes = [
            'nip',
            'nidn',
            'nuptk',
            'nama',
            'jabatan_akademik',
            'jabatan_struktural',
            'jabatan_fungsional',
            'ttd',
        ];

        $officialRoles = [
            'rektor',
            'wakil_rektor_1',
            'wakil_rektor_2',
            'wakil_rektor_3',
            'wakil_rektor_4',
            'dekan',
            'wakil_dekan_1',
            'wakil_dekan_2',
            'wakil_dekan_3',
            'wakil_dekan_4',
            'kajur',
            'kaprodi',
        ];

        $officialColumns = [];
        foreach ($officialAttributes as $attribute) {
            $officialColumns[] = [
                'key' => $attribute,
                'label' => __('academic.letter_templates.variables.official_attributes.'.$attribute),
            ];
        }

        $officialRows = [];
        foreach ($officialRoles as $role) {
            $tokens = [];
            foreach ($officialAttributes as $attribute) {
                $tokens[$attribute] = sprintf('{{%s_%s}}', $role, $attribute);
            }

            $officialRows[] = [
                'role_key' => $role,
                'role_label' => __('academic.letter_templates.variables.official_roles.'.$role),
                'tokens' => $tokens,
            ];
        }

        return [
            'groups' => [
                [
                    'key' => 'setting',
                    'title' => __('academic.letter_templates.variables.groups.setting'),
                    'variables' => [
                        ['token' => '{{no_surat}}', 'description' => __('academic.letter_templates.variables.items.no_surat')],
                        ['token' => '{{bulan_romawi}}', 'description' => __('academic.letter_templates.variables.items.bulan_romawi')],
                        ['token' => '{{bulan_biasa}}', 'description' => __('academic.letter_templates.variables.items.bulan_biasa')],
                        ['token' => '{{tahun_surat}}', 'description' => __('academic.letter_templates.variables.items.tahun_surat')],
                        ['token' => '{{tgl_cetak}}', 'description' => __('academic.letter_templates.variables.items.tgl_cetak')],
                        ['token' => '{{hari_cetak}}', 'description' => __('academic.letter_templates.variables.items.hari_cetak')],
                        ['token' => '{{bulan_cetak}}', 'description' => __('academic.letter_templates.variables.items.bulan_cetak')],
                        ['token' => '{{tahun_cetak}}', 'description' => __('academic.letter_templates.variables.items.tahun_cetak')],
                        ['token' => '{{nama_kota}}', 'description' => __('academic.letter_templates.variables.items.nama_kota')],
                    ],
                ],
                [
                    'key' => 'period',
                    'title' => __('academic.letter_templates.variables.groups.period'),
                    'variables' => [
                        ['token' => '{{id_periode}}', 'description' => __('academic.letter_templates.variables.items.id_periode')],
                        ['token' => '{{nama_periode}}', 'description' => __('academic.letter_templates.variables.items.nama_periode')],
                        ['token' => '{{nama_singkat_periode}}', 'description' => __('academic.letter_templates.variables.items.nama_singkat_periode')],
                        ['token' => '{{tahun_ajaran}}', 'description' => __('academic.letter_templates.variables.items.tahun_ajaran')],
                        ['token' => '{{semester_periode}}', 'description' => __('academic.letter_templates.variables.items.semester_periode')],
                    ],
                ],
                [
                    'key' => 'university',
                    'title' => __('academic.letter_templates.variables.groups.university'),
                    'variables' => [
                        ['token' => '{{kode_pt}}', 'description' => __('academic.letter_templates.variables.items.kode_pt')],
                        ['token' => '{{nama_pt}}', 'description' => __('academic.letter_templates.variables.items.nama_pt')],
                        ['token' => '{{nama_pt_en}}', 'description' => __('academic.letter_templates.variables.items.nama_pt_en')],
                        ['token' => '{{nama_singkat_pt}}', 'description' => __('academic.letter_templates.variables.items.nama_singkat_pt')],
                        ['token' => '{{alamat_pt}}', 'description' => __('academic.letter_templates.variables.items.alamat_pt')],
                        ['token' => '{{telepon_pt}}', 'description' => __('academic.letter_templates.variables.items.telepon_pt')],
                        ['token' => '{{email_pt}}', 'description' => __('academic.letter_templates.variables.items.email_pt')],
                        ['token' => '{{website_pt}}', 'description' => __('academic.letter_templates.variables.items.website_pt')],
                        ['token' => '{{akreditasi_pt}}', 'description' => __('academic.letter_templates.variables.items.akreditasi_pt')],
                        ['token' => '{{no_sk_akreditasi_pt}}', 'description' => __('academic.letter_templates.variables.items.no_sk_akreditasi_pt')],
                    ],
                ],
                [
                    'key' => 'faculty',
                    'title' => __('academic.letter_templates.variables.groups.faculty'),
                    'variables' => [
                        ['token' => '{{kode_fakultas}}', 'description' => __('academic.letter_templates.variables.items.kode_fakultas')],
                        ['token' => '{{nama_fakultas}}', 'description' => __('academic.letter_templates.variables.items.nama_fakultas')],
                        ['token' => '{{nama_fakultas_en}}', 'description' => __('academic.letter_templates.variables.items.nama_fakultas_en')],
                        ['token' => '{{nama_singkat_fakultas}}', 'description' => __('academic.letter_templates.variables.items.nama_singkat_fakultas')],
                        ['token' => '{{alamat_fakultas}}', 'description' => __('academic.letter_templates.variables.items.alamat_fakultas')],
                        ['token' => '{{telepon_fakultas}}', 'description' => __('academic.letter_templates.variables.items.telepon_fakultas')],
                    ],
                ],
                [
                    'key' => 'department',
                    'title' => __('academic.letter_templates.variables.groups.department'),
                    'variables' => [
                        ['token' => '{{kode_jurusan}}', 'description' => __('academic.letter_templates.variables.items.kode_jurusan')],
                        ['token' => '{{nama_jurusan}}', 'description' => __('academic.letter_templates.variables.items.nama_jurusan')],
                        ['token' => '{{nama_jurusan_en}}', 'description' => __('academic.letter_templates.variables.items.nama_jurusan_en')],
                        ['token' => '{{nama_singkat_jurusan}}', 'description' => __('academic.letter_templates.variables.items.nama_singkat_jurusan')],
                        ['token' => '{{alamat_jurusan}}', 'description' => __('academic.letter_templates.variables.items.alamat_jurusan')],
                        ['token' => '{{telepon_jurusan}}', 'description' => __('academic.letter_templates.variables.items.telepon_jurusan')],
                    ],
                ],
                [
                    'key' => 'study_program',
                    'title' => __('academic.letter_templates.variables.groups.study_program'),
                    'variables' => [
                        ['token' => '{{kode_prodi}}', 'description' => __('academic.letter_templates.variables.items.kode_prodi')],
                        ['token' => '{{nama_prodi}}', 'description' => __('academic.letter_templates.variables.items.nama_prodi')],
                        ['token' => '{{nama_prodi_en}}', 'description' => __('academic.letter_templates.variables.items.nama_prodi_en')],
                        ['token' => '{{nama_singkat_prodi}}', 'description' => __('academic.letter_templates.variables.items.nama_singkat_prodi')],
                        ['token' => '{{jenjang_prodi}}', 'description' => __('academic.letter_templates.variables.items.jenjang_prodi')],
                        ['token' => '{{gelar_prodi}}', 'description' => __('academic.letter_templates.variables.items.gelar_prodi')],
                        ['token' => '{{akreditasi_prodi}}', 'description' => __('academic.letter_templates.variables.items.akreditasi_prodi')],
                        ['token' => '{{no_sk_akreditasi_prodi}}', 'description' => __('academic.letter_templates.variables.items.no_sk_akreditasi_prodi')],
                        ['token' => '{{alamat_prodi}}', 'description' => __('academic.letter_templates.variables.items.alamat_prodi')],
                        ['token' => '{{telepon_prodi}}', 'description' => __('academic.letter_templates.variables.items.telepon_prodi')],
                        ['token' => '{{email_prodi}}', 'description' => __('academic.letter_templates.variables.items.email_prodi')],
                        ['token' => '{{website_prodi}}', 'description' => __('academic.letter_templates.variables.items.website_prodi')],
                    ],
                ],
            ],
            'officials' => [
                'title' => __('academic.letter_templates.variables.groups.officials'),
                'columns' => $officialColumns,
                'rows' => $officialRows,
            ],
        ];
    }

    /**
     * Resolve a human-readable work unit label dynamically from existing tables.
     */
    public function resolveUnitLabel(string $unitType, int $unitId): string
    {
        if ($unitType === LetterTemplate::UNIT_TYPE_UNIVERSITY) {
            $university = UniversityProfile::query()->find($unitId);

            return $university instanceof UniversityProfile
                ? (string) $university->name
                : sprintf('%s #%d', $unitType, $unitId);
        }

        if ($unitType === LetterTemplate::UNIT_TYPE_FACULTY) {
            $faculty = Faculty::query()->find($unitId);

            return $faculty instanceof Faculty
                ? (string) $faculty->name
                : sprintf('%s #%d', $unitType, $unitId);
        }

        if ($unitType === LetterTemplate::UNIT_TYPE_STUDY_PROGRAM) {
            $program = StudyProgram::query()->withoutUnitScope()->find($unitId);

            return $program instanceof StudyProgram
                ? $program->formatted_name
                : sprintf('%s #%d', $unitType, $unitId);
        }

        return sprintf('%s #%d', $unitType, $unitId);
    }

    /**
     * Build a composite-keyed lookup map ("{unit_type}:{unit_id}" => label) for zero-N+1 table display.
     *
     * @return array<string, string>
     */
    public function buildUnitLabelMap(): array
    {
        $map = [];

        foreach (UniversityProfile::query()->orderBy('id')->get(['id', 'name']) as $university) {
            $map[self::buildUnitKey(LetterTemplate::UNIT_TYPE_UNIVERSITY, (int) $university->getKey())] = (string) $university->name;
        }

        foreach (Faculty::query()->orderBy('code')->get(['id', 'name']) as $faculty) {
            $map[self::buildUnitKey(LetterTemplate::UNIT_TYPE_FACULTY, (int) $faculty->getKey())] = (string) $faculty->name;
        }

        foreach (StudyProgram::query()->withoutUnitScope()->orderBy('code')->get(['id', 'degree_level', 'name']) as $program) {
            $map[self::buildUnitKey(LetterTemplate::UNIT_TYPE_STUDY_PROGRAM, (int) $program->getKey())] = $program->formatted_name;
        }

        return $map;
    }

    /**
     * Build hierarchical work-unit select options ordered University -> Faculty -> Study Program.
     *
     * @return array<string, string>
     */
    public function getUnitOptions(): array
    {
        $options = [];
        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $options[self::buildUnitKey(LetterTemplate::UNIT_TYPE_UNIVERSITY, (int) $university->getKey())] = (string) $university->name;

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($faculties as $faculty) {
            $options[self::buildUnitKey(LetterTemplate::UNIT_TYPE_FACULTY, (int) $faculty->getKey())] = '— '.$faculty->name;

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $options[self::buildUnitKey(LetterTemplate::UNIT_TYPE_STUDY_PROGRAM, (int) $program->getKey())] = '—— '.$program->formatted_name;
            }
        }

        return $options;
    }

    /**
     * Build a composite unit key string ("{unit_type}:{unit_id}").
     */
    public static function buildUnitKey(string $unitType, int $unitId): string
    {
        return sprintf('%s:%d', $unitType, $unitId);
    }

    /**
     * Parse a composite unit key string into a [unit_type, unit_id] tuple.
     *
     * @return array{0: ?string, 1: ?int}
     */
    public static function parseUnitKey(?string $unitKey): array
    {
        if (blank($unitKey) || ! str_contains((string) $unitKey, ':')) {
            return [null, null];
        }

        [$unitType, $rawId] = explode(':', (string) $unitKey, 2);

        if (! in_array($unitType, LetterTemplate::UNIT_TYPES, true) || ! ctype_digit($rawId)) {
            return [null, null];
        }

        return [$unitType, (int) $rawId];
    }

    /**
     * Return student select options for the View page Preview selector, gracefully empty if absent.
     *
     * @return array<int, string>
     */
    public function getPreviewStudentOptions(): array
    {
        if (! Schema::hasTable('academic_students')) {
            return [];
        }

        return Student::query()
            ->withoutUnitScope()
            ->orderBy('nim')
            ->limit(150)
            ->get(['id', 'nim', 'full_name'])
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s — %s', $student->nim, $student->full_name),
            ])
            ->all();
    }

    /**
     * Return academic period select options ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getPreviewPeriodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve the default academic period ID for previewing (active period first, then latest by code).
     */
    public function resolveDefaultPreviewPeriodId(): ?int
    {
        $activeId = AcademicPeriod::query()
            ->active()
            ->orderByDesc('code')
            ->value('id');

        if ($activeId !== null) {
            return (int) $activeId;
        }

        $latestId = AcademicPeriod::query()
            ->orderByDesc('code')
            ->value('id');

        return $latestId !== null ? (int) $latestId : null;
    }

    /**
     * Locate an uploaded template .docx file on disk without throwing when seeded samples have no file.
     *
     * @return array{disk: string, path: string, download_name: string}|null
     */
    public function resolveStoredFile(LetterTemplate $template): ?array
    {
        $path = trim((string) ($template->file_path ?? ''));

        if ($path === '') {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                $downloadName = filled($template->original_filename)
                    ? (string) $template->original_filename
                    : basename($path);

                return [
                    'disk' => $disk,
                    'path' => $path,
                    'download_name' => $downloadName,
                ];
            }
        }

        return null;
    }

    /**
     * Build a complete logic-free ViewModel payload for the HTML/DomPDF letter template preview.
     *
     * @return array<string, mixed>
     */
    public function buildPreviewDocument(
        LetterTemplate $template,
        ?int $studentId = null,
        ?int $periodId = null,
    ): array {
        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $campus = $this->resolveCampusHeader($university);

        $period = $periodId !== null
            ? AcademicPeriod::query()->find($periodId)
            : null;

        if (! $period instanceof AcademicPeriod) {
            $defaultPeriodId = $this->resolveDefaultPreviewPeriodId();
            $period = $defaultPeriodId !== null ? AcademicPeriod::query()->find($defaultPeriodId) : null;
        }

        $student = null;
        if ($studentId !== null && Schema::hasTable('academic_students')) {
            $student = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty'])
                ->find($studentId);
        }

        $faculty = null;
        $program = null;
        $department = null;

        if ($template->unit_type === LetterTemplate::UNIT_TYPE_FACULTY) {
            $faculty = Faculty::query()->find((int) $template->unit_id);
        } elseif ($template->unit_type === LetterTemplate::UNIT_TYPE_STUDY_PROGRAM) {
            $program = StudyProgram::query()->withoutUnitScope()->with('faculty')->find((int) $template->unit_id);
            $faculty = $program?->faculty;
        }

        if (! $program instanceof StudyProgram && $student?->studyProgram instanceof StudyProgram) {
            $program = $student->studyProgram;
            $faculty ??= $program->faculty;
        }

        if ($faculty instanceof Faculty && Schema::hasTable('ref_departments')) {
            $department = RefDepartment::query()
                ->where('ref_faculty_id', $faculty->getKey())
                ->orderBy('code')
                ->first();
        }

        $activeRule = $this->resolveActiveNumbering($template);
        $previewNumber = $this->formatNumberPreview($activeRule);
        $storedFile = $this->resolveStoredFile($template);
        $unitLabel = $this->resolveUnitLabel((string) $template->unit_type, (int) $template->unit_id);
        $today = now();

        $resolvedNumberDisplay = $previewNumber
            ?? ($activeRule instanceof LetterTemplateNumbering
                ? __('academic.letter_templates.preview.manual_number_sample')
                : __('academic.letter_templates.preview.no_active_numbering'));

        $resolvedVariables = [
            ['token' => '{{no_surat}}', 'value' => $resolvedNumberDisplay],
            ['token' => '{{bulan_romawi}}', 'value' => $this->reportTemplateService->monthToRoman((int) $today->format('n'))],
            ['token' => '{{bulan_biasa}}', 'value' => $today->format('m')],
            ['token' => '{{tahun_surat}}', 'value' => $today->format('Y')],
            ['token' => '{{tgl_cetak}}', 'value' => $today->translatedFormat('d F Y')],
            ['token' => '{{id_periode}}', 'value' => $period?->code ?? '-'],
            ['token' => '{{nama_periode}}', 'value' => $period?->name ?? '-'],
            ['token' => '{{tahun_ajaran}}', 'value' => $period?->academic_year ?? '-'],
            ['token' => '{{kode_pt}}', 'value' => (string) ($university->unit_code ?: $campus['institution_code'])],
            ['token' => '{{nama_pt}}', 'value' => (string) $university->name],
            ['token' => '{{rektor_nama}}', 'value' => (string) ($university->rector_name ?: $campus['signatory_name'])],
            ['token' => '{{nama_fakultas}}', 'value' => (string) ($faculty?->name ?? '-')],
            ['token' => '{{dekan_nama}}', 'value' => (string) ($faculty?->dean_name ?? '-')],
            ['token' => '{{nama_jurusan}}', 'value' => (string) ($department?->name ?? '-')],
            ['token' => '{{kajur_nama}}', 'value' => (string) ($department?->head_of_department_name ?? '-')],
            ['token' => '{{nama_prodi}}', 'value' => (string) ($program?->formatted_name ?? '-')],
            ['token' => '{{kaprodi_nama}}', 'value' => (string) ($program?->head_of_program_name ?? '-')],
        ];

        $signatoryName = (string) ($faculty?->dean_name ?: $program?->head_of_program_name ?: $university->rector_name ?: $campus['signatory_name']);
        $signatoryTitle = $faculty instanceof Faculty
            ? __('academic.letter_templates.variables.official_roles.dekan').' '.$faculty->name
            : ($program instanceof StudyProgram
                ? __('academic.letter_templates.variables.official_roles.kaprodi').' '.$program->formatted_name
                : $campus['signatory_title']);

        return [
            'document_title' => $template->name,
            'document_subtitle' => sprintf('%s — %s', $template->page_file_label, $unitLabel),
            'campus' => $campus,
            'template' => [
                'id' => (int) $template->getKey(),
                'name' => (string) $template->name,
                'module' => (string) $template->module,
                'module_label' => $template->module_label,
                'page_file' => (string) $template->page_file,
                'page_file_label' => $template->page_file_label,
                'unit_label' => $unitLabel,
                'original_filename' => $template->original_filename,
                'has_file' => $storedFile !== null,
                'is_active' => (bool) $template->is_active,
                'description' => $template->description,
            ],
            'numbering' => [
                'has_rule' => $activeRule instanceof LetterTemplateNumbering,
                'type' => $activeRule?->numbering_type,
                'type_label' => $activeRule?->numbering_type_label ?? '-',
                'format' => $activeRule?->number_format ?? '-',
                'last_sequence' => $activeRule !== null ? (int) $activeRule->last_sequence : 0,
                'start_date' => $activeRule?->start_date?->translatedFormat('j F Y') ?? '-',
                'preview_number' => $resolvedNumberDisplay,
            ],
            'period' => [
                'code' => $period?->code ?? '-',
                'name' => $period?->name ?? '-',
                'academic_year' => $period?->academic_year ?? '-',
            ],
            'student' => [
                'exists' => $student instanceof Student,
                'nim' => $student?->nim ?? '-',
                'full_name' => $student?->full_name ?? __('academic.letter_templates.preview.sample_student_placeholder'),
                'study_program' => $student?->studyProgram?->formatted_name ?? ($program?->formatted_name ?? '-'),
                'faculty' => $student?->studyProgram?->faculty?->name ?? ($faculty?->name ?? '-'),
                'cohort_year' => $student?->cohort_year !== null ? (string) $student->cohort_year : '-',
                'semester_number' => $student?->current_semester !== null ? (string) $student->current_semester : '-',
            ],
            'signatory' => [
                'date_line' => $today->translatedFormat('d F Y'),
                'title' => $signatoryTitle,
                'name' => $signatoryName,
            ],
            'resolved_variables' => $resolvedVariables,
        ];
    }

    /**
     * Resolve CampusSettings letterhead metadata compatible with pdf.layouts.official.
     *
     * @return array<string, mixed>
     */
    private function resolveCampusHeader(UniversityProfile $university): array
    {
        $institutionName = (string) $university->name;
        $institutionCode = (string) ($university->unit_code ?: '001001');
        $foundationName = null;
        $letterheadTitle = $institutionName;
        $letterheadSubtitle = null;
        $address = $university->address;
        $phone = $university->phone;
        $email = $university->email;
        $website = $university->website;
        $signatoryName = (string) ($university->rector_name ?: '-');
        $signatoryTitle = __('academic.letter_templates.variables.official_roles.rektor');
        $signatoryIdNumber = '-';
        $logoDataUri = null;

        try {
            $campus = app(CampusSettings::class);
            $institutionName = filled($campus->institution_name) ? (string) $campus->institution_name : $institutionName;
            $institutionCode = filled($campus->institution_code) ? (string) $campus->institution_code : $institutionCode;
            $foundationName = filled($campus->foundation_name) ? (string) $campus->foundation_name : null;
            $letterheadTitle = filled($campus->letterhead_title) ? (string) $campus->letterhead_title : $institutionName;
            $letterheadSubtitle = filled($campus->letterhead_subtitle) ? (string) $campus->letterhead_subtitle : null;
            $address = filled($campus->address) ? (string) $campus->address : $address;
            $phone = filled($campus->phone) ? (string) $campus->phone : $phone;
            $email = filled($campus->email) ? (string) $campus->email : $email;
            $website = filled($campus->website) ? (string) $campus->website : $website;
            $signatoryName = filled($campus->signatory_name) ? (string) $campus->signatory_name : $signatoryName;
            $signatoryTitle = filled($campus->signatory_title) ? (string) $campus->signatory_title : $signatoryTitle;
            $signatoryIdNumber = filled($campus->signatory_id_number) ? (string) $campus->signatory_id_number : $signatoryIdNumber;

            if (filled($campus->logo_path) && Storage::disk('public')->exists((string) $campus->logo_path)) {
                $bytes = Storage::disk('public')->get((string) $campus->logo_path);
                $mime = Storage::disk('public')->mimeType((string) $campus->logo_path) ?: 'image/png';
                if (is_string($bytes) && $bytes !== '') {
                    $logoDataUri = sprintf('data:%s;base64,%s', $mime, base64_encode($bytes));
                }
            }
        } catch (Throwable) {
            // Fall back cleanly to UniversityProfile metadata when Spatie settings are unavailable.
        }

        $contactParts = array_filter([
            filled($phone) ? 'Telp: '.$phone : null,
            filled($email) ? 'Email: '.$email : null,
            filled($website) ? $website : null,
        ]);

        return [
            'institution_name' => $institutionName,
            'institution_code' => $institutionCode,
            'foundation_name' => $foundationName,
            'letterhead_title' => $letterheadTitle,
            'letterhead_subtitle' => $letterheadSubtitle,
            'address' => $address,
            'contact_line' => $contactParts !== [] ? implode(' | ', $contactParts) : null,
            'signatory_name' => $signatoryName,
            'signatory_title' => $signatoryTitle,
            'signatory_id_number' => $signatoryIdNumber,
            'logo_data_uri' => $logoDataUri,
            'printed_date' => now()->translatedFormat('d F Y H:i'),
        ];
    }
}
