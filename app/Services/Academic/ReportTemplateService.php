<?php

namespace App\Services\Academic;

use App\Models\Academic\ReportTemplate;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Manages SIM Akademik report templates and placeholder interpolation for official
 * letters such as Surat Keterangan Aktif Kuliah (active_student_letter).
 */
class ReportTemplateService
{
    /**
     * Canonical Roman numeral month mapping (1..12 => I..XII).
     *
     * @var array<int, string>
     */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * Return the active student letter template row, initializing it idempotently if absent.
     */
    public function getActiveStudentLetterTemplate(): ReportTemplate
    {
        return ReportTemplate::query()->firstOrCreate(
            ['code' => ReportTemplate::CODE_ACTIVE_STUDENT_LETTER],
            [
                'name' => 'Template Surat Keterangan Aktif',
                'header_content' => null,
                'opening_sentence' => null,
                'closing_sentence' => null,
                'is_active' => true,
            ],
        );
    }

    /**
     * Persist updated rich-text fields for the active student letter template transactionally.
     *
     * @param  array{header_content?: ?string, opening_sentence?: ?string, closing_sentence?: ?string}  $attributes
     */
    public function updateActiveStudentLetterTemplate(array $attributes): ReportTemplate
    {
        return DB::transaction(function () use ($attributes): ReportTemplate {
            $template = $this->getActiveStudentLetterTemplate();

            $template->fill([
                'header_content' => $this->normalizeRichHtml($attributes['header_content'] ?? null),
                'opening_sentence' => $this->normalizeRichHtml($attributes['opening_sentence'] ?? null),
                'closing_sentence' => $this->normalizeRichHtml($attributes['closing_sentence'] ?? null),
            ]);

            $template->save();

            return $template->refresh();
        });
    }

    /**
     * Replace supported letter number placeholders cleanly inside a rich-text HTML fragment.
     *
     * Supported tokens: {{no_surat}}, {{bulan_romawi}}, {{bulan_biasa}}, {{tahun_surat}}.
     *
     * @param  array{
     *     no_surat?: string|int|null,
     *     bulan_romawi?: string|null,
     *     bulan_biasa?: string|int|null,
     *     tahun_surat?: string|int|null,
     *     date?: DateTimeInterface|string|null,
     *     month?: int|null
     * }  $context
     */
    public function renderPlaceholders(?string $html, array $context = []): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $date = $this->resolveReferenceDate($context['date'] ?? null);
        $month = isset($context['month']) ? (int) $context['month'] : (int) $date->format('n');

        $replacements = [
            'no_surat' => e((string) ($context['no_surat'] ?? '')),
            'bulan_romawi' => e((string) ($context['bulan_romawi'] ?? $this->monthToRoman($month))),
            'bulan_biasa' => e(
                isset($context['bulan_biasa']) && (string) $context['bulan_biasa'] !== ''
                    ? (string) $context['bulan_biasa']
                    : str_pad((string) max(1, min(12, $month)), 2, '0', STR_PAD_LEFT)
            ),
            'tahun_surat' => e((string) ($context['tahun_surat'] ?? $date->format('Y'))),
        ];

        $rendered = preg_replace_callback(
            '/\{\{\s*(no_surat|bulan_romawi|bulan_biasa|tahun_surat)\s*\}\}/',
            static fn (array $matches): string => $replacements[$matches[1]] ?? $matches[0],
            $html,
        );

        return is_string($rendered) ? $rendered : $html;
    }

    /**
     * Convert a calendar month integer (1..12) to its uppercase Roman numeral (I..XII).
     */
    public function monthToRoman(int $month): string
    {
        $normalized = max(1, min(12, $month));

        return self::ROMAN_MONTHS[$normalized];
    }

    /**
     * Determine whether a RichEditor HTML value contains meaningful content beyond empty paragraphs.
     */
    public function hasMeaningfulHtml(?string $html): bool
    {
        if ($html === null) {
            return false;
        }

        $trimmed = trim($html);

        if ($trimmed === '') {
            return false;
        }

        if (preg_match('/<(img|hr|table)\b/i', $trimmed) === 1) {
            return true;
        }

        $plainText = html_entity_decode(strip_tags($trimmed), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainText = str_replace("\u{00A0}", ' ', $plainText);

        return trim($plainText) !== '';
    }

    /**
     * Normalize empty TipTap/RichEditor markup (e.g. "<p></p>") to null for clean fallback behavior.
     */
    public function normalizeRichHtml(?string $html): ?string
    {
        if (! $this->hasMeaningfulHtml($html)) {
            return null;
        }

        return trim((string) $html);
    }

    /**
     * Return localized placeholder token reference rows for the template editor callout.
     *
     * @return list<array{token: string, description: string}>
     */
    public function placeholderReferenceRows(): array
    {
        return [
            [
                'token' => '{{no_surat}}',
                'description' => __('academic.report_templates.active_student_letter.placeholders.no_surat'),
            ],
            [
                'token' => '{{bulan_romawi}}',
                'description' => __('academic.report_templates.active_student_letter.placeholders.bulan_romawi'),
            ],
            [
                'token' => '{{bulan_biasa}}',
                'description' => __('academic.report_templates.active_student_letter.placeholders.bulan_biasa'),
            ],
            [
                'token' => '{{tahun_surat}}',
                'description' => __('academic.report_templates.active_student_letter.placeholders.tahun_surat'),
            ],
        ];
    }

    /**
     * Resolve a Carbon reference date from an optional context value.
     */
    private function resolveReferenceDate(DateTimeInterface|string|null $date): Carbon
    {
        if ($date instanceof Carbon) {
            return $date;
        }

        if ($date instanceof DateTimeInterface) {
            return Carbon::instance($date);
        }

        if (is_string($date) && trim($date) !== '') {
            return Carbon::parse($date);
        }

        return now();
    }
}
