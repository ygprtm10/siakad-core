<?php

namespace App\Services\Academic;

use App\Enums\SemesterType;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds a logic-free ViewModel payload for the standalone printable Active Student Certificate
 * (SEVIMA rep_surataktif / Surat Keterangan Aktif Kuliah).
 */
class ActiveStudentCertificateService
{
    public function __construct(
        private readonly SystemSettingService $systemSettingService,
        private readonly StudentReportService $studentReportService,
        private readonly ReportTemplateService $reportTemplateService,
    ) {}

    /**
     * Build the complete ViewModel payload for the Active Student Certificate Blade template.
     *
     * @return array{
     *     document_title: string,
     *     toolbar_title: string,
     *     print_button_label: string,
     *     report_header_html: string,
     *     custom_header_html: ?string,
     *     certificate_heading: string,
     *     certificate_number_label: string,
     *     certificate_number: string,
     *     intro_text: string,
     *     opening_html: ?string,
     *     closing_text: string,
     *     closing_html: ?string,
     *     student_rows: list<array{number: string, label: string, value: string}>,
     *     parent_section_note: string,
     *     parent_rows: list<array{number: string, label: string, value: string}>,
     *     signature: array{
     *         city_date: string,
     *         title: string,
     *         institution_name: string,
     *         signer_name: string,
     *         signer_subtitle: string
     *     }
     * }
     */
    public function buildPayload(Student $student, StudentSemesterStatus $semester): array
    {
        $student->loadMissing([
            'studyProgram.faculty',
            'domicileProvince',
            'domicileRegency',
            'domicileDistrict',
            'ktpProvince',
            'ktpRegency',
            'ktpDistrict',
            'fatherOccupation',
            'motherOccupation',
        ]);
        $semester->loadMissing('academicPeriod');

        $institutionName = $this->resolveInstitutionName();
        $programDisplay = $this->formatStudyProgram($student);
        $semesterNumber = max(1, (int) $semester->semester_number);
        $semesterFormatted = $this->formatSemesterRomanWithWords($semesterNumber);
        $periodFormatted = $this->formatAcademicPeriod($semester);
        $certificateNumber = filled($semester->sk_number)
            ? (string) $semester->sk_number
            : sprintf('SK-AKTIF/%s/%s', $semester->academicPeriod?->code ?? now()->format('Y'), $student->nim);

        $city = $this->resolveCity();
        $issueDateCarbon = $semester->sk_date ?? now();
        $issueDate = $issueDateCarbon->translatedFormat('d F Y');

        $template = $this->reportTemplateService->getActiveStudentLetterTemplate();
        $placeholderContext = [
            'no_surat' => $certificateNumber,
            'date' => $issueDateCarbon,
        ];

        $customHeaderHtml = ($template->is_active && $this->reportTemplateService->hasMeaningfulHtml($template->header_content))
            ? Str::sanitizeHtml($this->reportTemplateService->renderPlaceholders($template->header_content, $placeholderContext))
            : null;

        $openingHtml = ($template->is_active && $this->reportTemplateService->hasMeaningfulHtml($template->opening_sentence))
            ? Str::sanitizeHtml($this->reportTemplateService->renderPlaceholders($template->opening_sentence, $placeholderContext))
            : null;

        $closingHtml = ($template->is_active && $this->reportTemplateService->hasMeaningfulHtml($template->closing_sentence))
            ? Str::sanitizeHtml($this->reportTemplateService->renderPlaceholders($template->closing_sentence, $placeholderContext))
            : null;

        return [
            'document_title' => sprintf(
                '%s - %s (%s)',
                __('academic.semester_statuses.certificate.toolbar_title'),
                $student->full_name,
                $student->nim,
            ),
            'toolbar_title' => __('academic.semester_statuses.certificate.toolbar_title'),
            'print_button_label' => __('academic.students.actions.print_now'),
            'report_header_html' => $this->studentReportService->resolveReportHeaderHtml(),
            'custom_header_html' => $customHeaderHtml,
            'certificate_heading' => __('academic.semester_statuses.certificate.heading'),
            'certificate_number_label' => __('academic.semester_statuses.certificate.number_label'),
            'certificate_number' => $certificateNumber,
            'intro_text' => __('academic.semester_statuses.certificate.intro_text', [
                'institution' => $institutionName,
            ]),
            'opening_html' => $openingHtml,
            'closing_text' => __('academic.semester_statuses.certificate.closing_text'),
            'closing_html' => $closingHtml,
            'student_rows' => [
                [
                    'number' => '1.',
                    'label' => __('academic.semester_statuses.certificate.lines.name'),
                    'value' => (string) $student->full_name,
                ],
                [
                    'number' => '2.',
                    'label' => __('academic.semester_statuses.certificate.lines.nim'),
                    'value' => (string) $student->nim,
                ],
                [
                    'number' => '3.',
                    'label' => __('academic.semester_statuses.certificate.lines.address'),
                    'value' => $this->formatStudentAddress($student),
                ],
                [
                    'number' => '4.',
                    'label' => __('academic.semester_statuses.certificate.lines.birth_place_date'),
                    'value' => $this->formatBirthPlaceDate($student),
                ],
                [
                    'number' => '5.',
                    'label' => __('academic.semester_statuses.certificate.lines.institution_program'),
                    'value' => sprintf('%s — %s', $institutionName, $programDisplay),
                ],
                [
                    'number' => '6.',
                    'label' => __('academic.semester_statuses.certificate.lines.level_semester'),
                    'value' => $semesterFormatted,
                ],
                [
                    'number' => '7.',
                    'label' => __('academic.semester_statuses.certificate.lines.academic_period'),
                    'value' => $periodFormatted,
                ],
            ],
            'parent_section_note' => __('academic.semester_statuses.certificate.parent_section_note'),
            'parent_rows' => [
                [
                    'number' => '8.',
                    'label' => __('academic.semester_statuses.certificate.lines.father_name'),
                    'value' => filled($student->father_name) ? (string) $student->father_name : '-',
                ],
                [
                    'number' => '9.',
                    'label' => __('academic.semester_statuses.certificate.lines.father_occupation'),
                    'value' => filled($student->fatherOccupation?->name) ? (string) $student->fatherOccupation->name : '-',
                ],
                [
                    'number' => '10.',
                    'label' => __('academic.semester_statuses.certificate.lines.father_address'),
                    'value' => filled($student->father_address) ? (string) $student->father_address : '-',
                ],
                [
                    'number' => '11.',
                    'label' => __('academic.semester_statuses.certificate.lines.mother_name'),
                    'value' => filled($student->mother_name) ? (string) $student->mother_name : '-',
                ],
                [
                    'number' => '12.',
                    'label' => __('academic.semester_statuses.certificate.lines.mother_occupation'),
                    'value' => filled($student->motherOccupation?->name) ? (string) $student->motherOccupation->name : '-',
                ],
                [
                    'number' => '13.',
                    'label' => __('academic.semester_statuses.certificate.lines.mother_address'),
                    'value' => filled($student->mother_address) ? (string) $student->mother_address : '-',
                ],
            ],
            'signature' => [
                'city_date' => sprintf('%s, %s', $city, $issueDate),
                'title' => __('academic.semester_statuses.certificate.baak_title'),
                'institution_name' => $institutionName,
                'signer_name' => __('academic.semester_statuses.certificate.baak_signer_placeholder'),
                'signer_subtitle' => __('academic.semester_statuses.certificate.baak_nip_placeholder'),
            ],
        ];
    }

    /**
     * Format a semester integer (1..14+) into Roman numeral plus localized words, e.g. "I (Satu)".
     */
    public function formatSemesterRomanWithWords(int $semester): string
    {
        $roman = $this->toRomanNumeral($semester);
        $wordKey = 'academic.semester_statuses.certificate.semester_words.'.$semester;
        $translated = __($wordKey);
        $word = $translated !== $wordKey ? (string) $translated : (string) $semester;

        return sprintf('%s (%s)', $roman, $word);
    }

    /**
     * Convert a positive integer into its uppercase Roman numeral representation.
     */
    public function toRomanNumeral(int $number): string
    {
        $number = max(1, $number);
        $map = [
            1000 => 'M',
            900 => 'CM',
            500 => 'D',
            400 => 'CD',
            100 => 'C',
            90 => 'XC',
            50 => 'L',
            40 => 'XL',
            10 => 'X',
            9 => 'IX',
            5 => 'V',
            4 => 'IV',
            1 => 'I',
        ];

        $result = '';

        foreach ($map as $value => $symbol) {
            while ($number >= $value) {
                $result .= $symbol;
                $number -= $value;
            }
        }

        return $result;
    }

    /**
     * Format student domicile or KTP street address with regional hierarchy.
     */
    private function formatStudentAddress(Student $student): string
    {
        $street = $student->domicile_address ?: $student->ktp_address ?: $student->street_address;
        $rt = $student->domicile_rt ?: $student->ktp_rt ?: $student->rt;
        $rw = $student->domicile_rw ?: $student->ktp_rw ?: $student->rw;
        $village = $student->domicile_village ?: $student->ktp_village ?: $student->village;
        $district = $student->domicileDistrict?->name ?: $student->ktpDistrict?->name;
        $regency = $student->domicileRegency?->name ?: $student->ktpRegency?->name;
        $province = $student->domicileProvince?->name ?: $student->ktpProvince?->name;
        $postal = $student->domicile_postal_code ?: $student->ktp_postal_code ?: $student->postal_code;

        $parts = [];

        if (filled($street)) {
            $parts[] = trim((string) $street);
        }

        if (filled($rt) || filled($rw)) {
            $parts[] = sprintf('RT %s / RW %s', $rt ?: '-', $rw ?: '-');
        }

        foreach ([$village, $district, $regency, $province] as $segment) {
            if (filled($segment)) {
                $parts[] = trim((string) $segment);
            }
        }

        if (filled($postal)) {
            $parts[] = trim((string) $postal);
        }

        return $parts !== [] ? implode(', ', $parts) : '-';
    }

    /**
     * Format student birth place and localized birth date.
     */
    private function formatBirthPlaceDate(Student $student): string
    {
        $place = filled($student->birth_place) ? trim((string) $student->birth_place) : null;
        $date = $student->birth_date !== null ? $student->birth_date->translatedFormat('d F Y') : null;

        if ($place !== null && $date !== null) {
            return sprintf('%s, %s', $place, $date);
        }

        return $place ?? $date ?? '-';
    }

    /**
     * Format degree level and study program name.
     */
    private function formatStudyProgram(Student $student): string
    {
        $program = $student->studyProgram;

        if ($program === null) {
            return '-';
        }

        $degree = filled($program->degree_level) ? trim((string) $program->degree_level) : null;

        return $degree !== null
            ? sprintf('%s - %s', $degree, $program->name)
            : (string) $program->name;
    }

    /**
     * Format the academic period line (e.g. "Ganjil / 2026/2027 (20261)").
     */
    private function formatAcademicPeriod(StudentSemesterStatus $semester): string
    {
        $period = $semester->academicPeriod;

        if ($period === null) {
            return '-';
        }

        $semesterLabel = $period->semester_type instanceof SemesterType
            ? $period->semester_type->getLabel()
            : (string) $period->name;

        if (filled($period->academic_year)) {
            return sprintf('%s / %s (%s)', $semesterLabel, $period->academic_year, $period->code);
        }

        return sprintf('%s (%s)', $period->name, $period->code);
    }

    /**
     * Resolve institution name from SystemSettingService or CampusSettings.
     */
    private function resolveInstitutionName(): string
    {
        $fromSetting = $this->systemSettingService->get('university_name');

        if (is_string($fromSetting) && trim($fromSetting) !== '') {
            return $fromSetting;
        }

        try {
            return (string) (app(CampusSettings::class)->institution_name ?: config('app.name', 'SIAKAD Core'));
        } catch (Throwable) {
            return (string) config('app.name', 'SIAKAD Core');
        }
    }

    /**
     * Resolve institutional city from SystemSettingService for signature date line.
     */
    private function resolveCity(): string
    {
        $city = $this->systemSettingService->get('university_city');

        if (is_string($city) && trim($city) !== '') {
            return $city;
        }

        return 'Jakarta';
    }
}
