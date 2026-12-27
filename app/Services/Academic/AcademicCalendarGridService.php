<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\AcademicCalendars\AcademicCalendarResource;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAcademicCalendar;
use Illuminate\Support\Carbon;

/**
 * Pure domain service computing the monthly 7-column Sunday-Saturday calendar grid,
 * multi-day spanning bar lanes, readable solid-color contrast, and event detail payloads
 * for SIM Akademik Portal > Kegiatan > Monitoring Kalender Akad.
 */
class AcademicCalendarGridService
{
    public const DEFAULT_BAR_COLOR = '#477AE3';

    /**
     * Fetch selectable academic period options ordered by code descending.
     *
     * @return array<int, string>
     */
    public function periodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Build localized month options (1..12).
     *
     * @return array<int, string>
     */
    public function monthOptions(): array
    {
        $options = [];

        for ($month = 1; $month <= 12; $month++) {
            $options[$month] = __('academic.activities.monitor.months.'.$month);
        }

        return $options;
    }

    /**
     * Build localized 7-column Sunday-Saturday weekday header labels.
     *
     * @return list<string>
     */
    public function weekdayHeaders(): array
    {
        return [
            __('academic.activities.monitor.weekdays.sun'),
            __('academic.activities.monitor.weekdays.mon'),
            __('academic.activities.monitor.weekdays.tue'),
            __('academic.activities.monitor.weekdays.wed'),
            __('academic.activities.monitor.weekdays.thu'),
            __('academic.activities.monitor.weekdays.fri'),
            __('academic.activities.monitor.weekdays.sat'),
        ];
    }

    /**
     * Resolve the default active academic period ID (falling back to latest period).
     */
    public function resolveDefaultPeriodId(): ?int
    {
        $id = AcademicPeriod::query()
            ->active()
            ->orderByDesc('code')
            ->value('id')
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Resolve the anchor year and month for a given academic period when switching periods.
     *
     * @return array{year: int, month: int}
     */
    public function resolvePeriodStartYearAndMonth(?AcademicPeriod $period): array
    {
        if (! $period instanceof AcademicPeriod) {
            return [
                'year' => (int) now()->year,
                'month' => (int) now()->month,
            ];
        }

        $anchorDate = $period->lecture_start_date ?? $period->start_date;

        if ($anchorDate !== null) {
            return [
                'year' => (int) $anchorDate->year,
                'month' => (int) $anchorDate->month,
            ];
        }

        $earliestEventStart = RefAcademicCalendar::query()
            ->where('ref_academic_period_id', $period->getKey())
            ->orderBy('start_date')
            ->value('start_date');

        if ($earliestEventStart !== null) {
            $parsed = Carbon::parse((string) $earliestEventStart);

            return [
                'year' => (int) $parsed->year,
                'month' => (int) $parsed->month,
            ];
        }

        $code = trim((string) $period->code);

        if (strlen($code) >= 5 && ctype_digit(substr($code, 0, 5))) {
            $year = (int) substr($code, 0, 4);
            $semesterDigit = substr($code, 4, 1);
            $month = match ($semesterDigit) {
                '1' => 9,
                '2' => 2,
                '3' => 7,
                default => 1,
            };

            return ['year' => $year, 'month' => $month];
        }

        return [
            'year' => (int) now()->year,
            'month' => (int) now()->month,
        ];
    }

    /**
     * Build the complete Blade-ready monthly grid view model with lane-packed multi-day event bars.
     *
     * @return array{
     *     monthTitle: string,
     *     weekdays: list<string>,
     *     weeks: list<array{
     *         days: list<array{date: string, dayNumber: int, isCurrentMonth: bool, isToday: bool, isWeekend: bool}>,
     *         lanes: list<list<array{
     *             id: int,
     *             label: string,
     *             title: string,
     *             backgroundColor: string,
     *             textColor: string,
     *             startCol: int,
     *             span: int,
     *             barStyle: string
     *         }>>
     *     }>,
     *     eventCount: int
     * }
     */
    public function buildMonthGrid(?int $periodId, int $year, int $month, bool $activeOnly = false): array
    {
        $safeMonth = max(1, min(12, $month));
        $safeYear = max(1990, min(2100, $year));

        $firstOfMonth = Carbon::create($safeYear, $safeMonth, 1)->startOfDay();
        $lastOfMonth = $firstOfMonth->copy()->endOfMonth()->startOfDay();

        $gridStart = $firstOfMonth->copy()->startOfWeek(Carbon::SUNDAY)->startOfDay();
        $gridEnd = $lastOfMonth->copy()->endOfWeek(Carbon::SATURDAY)->startOfDay();

        $events = $periodId !== null
            ? RefAcademicCalendar::query()
                ->with(['academicPeriod', 'activity'])
                ->where('ref_academic_period_id', $periodId)
                ->when($activeOnly, fn ($query) => $query->where('is_active', true))
                ->whereDate('start_date', '<=', $gridEnd->toDateString())
                ->whereDate('end_date', '>=', $gridStart->toDateString())
                ->orderBy('start_date')
                ->orderByDesc('end_date')
                ->orderBy('id')
                ->get()
            : collect();

        $todayString = now()->toDateString();
        $weeks = [];
        $cursor = $gridStart->copy();

        while ($cursor->lte($gridEnd)) {
            $weekStart = $cursor->copy()->startOfDay();
            $weekEnd = $weekStart->copy()->addDays(6)->startOfDay();

            $days = [];
            for ($offset = 0; $offset < 7; $offset++) {
                $day = $weekStart->copy()->addDays($offset);
                $dateString = $day->toDateString();

                $days[] = [
                    'date' => $dateString,
                    'dayNumber' => (int) $day->day,
                    'isCurrentMonth' => $day->month === $safeMonth && $day->year === $safeYear,
                    'isToday' => $dateString === $todayString,
                    'isWeekend' => $offset === 0 || $offset === 6,
                ];
            }

            /** @var list<list<array{startCol: int, endCol: int, bar: array<string, mixed>}>> $occupiedLanes */
            $occupiedLanes = [];

            foreach ($events as $event) {
                $eventStart = $event->start_date?->copy()->startOfDay();
                $eventEnd = $event->end_date?->copy()->startOfDay();

                if ($eventStart === null || $eventEnd === null) {
                    continue;
                }

                if ($eventEnd->lt($weekStart) || $eventStart->gt($weekEnd)) {
                    continue;
                }

                $segmentStart = $eventStart->lt($weekStart) ? $weekStart : $eventStart;
                $segmentEnd = $eventEnd->gt($weekEnd) ? $weekEnd : $eventEnd;

                $startCol = (int) $weekStart->diffInDays($segmentStart) + 1;
                $endCol = (int) $weekStart->diffInDays($segmentEnd) + 1;
                $span = $endCol - $startCol + 1;

                $continuesBefore = $eventStart->lt($weekStart);
                $continuesAfter = $eventEnd->gt($weekEnd);

                $backgroundColor = $event->activity?->normalizedBackgroundColor() ?? self::DEFAULT_BAR_COLOR;
                $textColor = $this->resolveReadableTextColor($backgroundColor);
                $label = $this->formatEventBarLabel($event);

                $radiusLeft = $continuesBefore ? '0' : '0.25rem';
                $radiusRight = $continuesAfter ? '0' : '0.25rem';
                $marginLeft = $continuesBefore ? '0' : '0.2rem';
                $marginRight = $continuesAfter ? '0' : '0.2rem';

                $barStyle = sprintf(
                    'grid-column: %d / span %d; background-color: %s; color: %s; border: 0; border-radius: %s %s %s %s; margin: 1px %s 1px %s; padding: 0.22rem 0.5rem; font-size: 0.75rem; font-weight: 600; line-height: 1.3; text-align: left; cursor: pointer; min-width: 0; overflow: hidden;',
                    $startCol,
                    $span,
                    $backgroundColor,
                    $textColor,
                    $radiusLeft,
                    $radiusRight,
                    $radiusRight,
                    $radiusLeft,
                    $marginRight,
                    $marginLeft,
                );

                $bar = [
                    'id' => (int) $event->getKey(),
                    'label' => $label,
                    'title' => $label,
                    'backgroundColor' => $backgroundColor,
                    'textColor' => $textColor,
                    'startCol' => $startCol,
                    'span' => $span,
                    'barStyle' => $barStyle,
                ];

                $placed = false;

                foreach ($occupiedLanes as &$laneEntries) {
                    $hasConflict = false;

                    foreach ($laneEntries as $existing) {
                        if ($startCol <= $existing['endCol'] && $endCol >= $existing['startCol']) {
                            $hasConflict = true;

                            break;
                        }
                    }

                    if (! $hasConflict) {
                        $laneEntries[] = [
                            'startCol' => $startCol,
                            'endCol' => $endCol,
                            'bar' => $bar,
                        ];
                        $placed = true;

                        break;
                    }
                }
                unset($laneEntries);

                if (! $placed) {
                    $occupiedLanes[] = [[
                        'startCol' => $startCol,
                        'endCol' => $endCol,
                        'bar' => $bar,
                    ]];
                }
            }

            $lanes = [];
            foreach ($occupiedLanes as $laneEntries) {
                usort($laneEntries, static fn (array $a, array $b): int => $a['startCol'] <=> $b['startCol']);
                $lanes[] = array_map(static fn (array $item): array => $item['bar'], $laneEntries);
            }

            $weeks[] = [
                'days' => $days,
                'lanes' => $lanes,
            ];

            $cursor->addWeek();
        }

        $monthName = __('academic.activities.monitor.months.'.$safeMonth);

        return [
            'monthTitle' => sprintf('%s %d', $monthName, $safeYear),
            'weekdays' => $this->weekdayHeaders(),
            'weeks' => $weeks,
            'eventCount' => $events->count(),
        ];
    }

    /**
     * Build the event detail payload shown inside the native Filament modal on bar click.
     *
     * @return array{
     *     id: int,
     *     period_id: int,
     *     period_name: string,
     *     activity_name: string,
     *     background_color: string,
     *     text_color: string,
     *     start_date: string,
     *     end_date: string,
     *     description: string,
     *     is_holiday: bool,
     *     holiday_label: string,
     *     edit_url: string
     * }|null
     */
    public function buildEventDetail(int $calendarId): ?array
    {
        $calendar = RefAcademicCalendar::query()
            ->with(['academicPeriod', 'activity'])
            ->find($calendarId);

        if (! $calendar instanceof RefAcademicCalendar) {
            return null;
        }

        $backgroundColor = $calendar->activity?->normalizedBackgroundColor() ?? self::DEFAULT_BAR_COLOR;
        $textColor = $this->resolveReadableTextColor($backgroundColor);

        return [
            'id' => (int) $calendar->getKey(),
            'period_id' => (int) $calendar->ref_academic_period_id,
            'period_name' => (string) ($calendar->academicPeriod?->name ?? '-'),
            'activity_name' => (string) ($calendar->activity?->name ?? '-'),
            'background_color' => $backgroundColor,
            'text_color' => $textColor,
            'start_date' => AcademicPeriod::formatLocalizedDate($calendar->start_date, true) ?? '-',
            'end_date' => AcademicPeriod::formatLocalizedDate($calendar->end_date, true) ?? '-',
            'description' => $calendar->resolved_description !== '' ? $calendar->resolved_description : '-',
            'is_holiday' => (bool) $calendar->is_holiday,
            'holiday_label' => $calendar->is_holiday
                ? __('academic.activities.monitor.modal.holiday_yes')
                : __('academic.activities.monitor.modal.holiday_no'),
            'edit_url' => AcademicCalendarResource::getUrl('index', [
                'tableFilters' => [
                    'ref_academic_period_id' => [
                        'value' => $calendar->ref_academic_period_id,
                    ],
                ],
            ], panel: 'academic'),
        ];
    }

    /**
     * Format the multi-day bar label: "{description} ({start full date} - {end full date})".
     */
    public function formatEventBarLabel(RefAcademicCalendar $calendar): string
    {
        $description = $calendar->resolved_description !== ''
            ? $calendar->resolved_description
            : (string) ($calendar->activity?->name ?? '-');

        $startFormatted = AcademicPeriod::formatLocalizedDate($calendar->start_date, true) ?? '-';
        $endFormatted = AcademicPeriod::formatLocalizedDate($calendar->end_date, true) ?? '-';

        return sprintf('%s (%s - %s)', $description, $startFormatted, $endFormatted);
    }

    /**
     * Compute WCAG-based readable text color (#FFFFFF or #111827) for a solid hex bar background.
     */
    public function resolveReadableTextColor(string $hexColor): string
    {
        $clean = ltrim(trim($hexColor), '#');

        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }

        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return '#FFFFFF';
        }

        $red = hexdec(substr($clean, 0, 2));
        $green = hexdec(substr($clean, 2, 2));
        $blue = hexdec(substr($clean, 4, 2));

        // Perceived brightness (YIQ formula) favoring crisp white text on saturated bars.
        $yiq = (($red * 299) + ($green * 587) + ($blue * 114)) / 1000;

        return $yiq >= 190 ? '#111827' : '#FFFFFF';
    }
}
