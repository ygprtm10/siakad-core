<?php

namespace Database\Seeders;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefAcademicCalendar;
use Illuminate\Database\Seeder;

/**
 * Idempotent seeder for SIM Akademik Portal > Kegiatan:
 * - Preserves all existing ref_academic_activities rows/codes/colors while ensuring
 *   the full SEVIMA activity catalog exists.
 * - Seeds sample academic calendar events for 20241 (2024 Ganjil) gracefully when present.
 */
class AcademicActivityAndCalendarSeeder extends Seeder
{
    /**
     * Seed academic activities and academic calendar events idempotently.
     */
    public function run(): void
    {
        $this->seedActivities();
        $this->backfillExistingCalendars();
        $this->seedSampleCalendarsFor2024Odd();
    }

    /**
     * Ensure all confirmed SEVIMA academic activity types exist while preserving
     * existing codes and custom colors.
     */
    private function seedActivities(): void
    {
        $definitions = [
            ['name' => 'KKN', 'preferred_code' => '01', 'default_color' => '#FF0080'],
            ['name' => 'PKL', 'preferred_code' => '02', 'default_color' => '#ACA253'],
            ['name' => 'Workshop', 'preferred_code' => '03', 'default_color' => null],
            ['name' => 'Pameran', 'preferred_code' => '04', 'default_color' => null],
            ['name' => 'Lain-lain', 'preferred_code' => '13', 'default_color' => null],
            ['name' => 'Perkuliahan', 'preferred_code' => '14', 'default_color' => '#FF8000'],
            ['name' => 'Pembayaran', 'preferred_code' => '15', 'default_color' => '#EE341A'],
            ['name' => 'Yudisium', 'preferred_code' => '16', 'default_color' => null],
            ['name' => 'Wisuda', 'preferred_code' => '17', 'default_color' => null],
            ['name' => 'Libur Akademik', 'preferred_code' => '18', 'default_color' => null],
            ['name' => 'Libur Nasional', 'preferred_code' => '19', 'default_color' => null],
            ['name' => 'Penerimaan Mahasiswa Baru', 'preferred_code' => '20', 'default_color' => null],
            ['name' => 'Orientasi Mahasiswa', 'preferred_code' => '21', 'default_color' => '#9A7260'],
            ['name' => 'Seminar Proposal', 'preferred_code' => '22', 'default_color' => null],
        ];

        $usedCodes = RefAcademicActivity::query()
            ->pluck('code')
            ->map(static fn (mixed $code): string => (string) $code)
            ->all();

        foreach ($definitions as $definition) {
            $existing = RefAcademicActivity::query()
                ->where('name', $definition['name'])
                ->first();

            if ($existing instanceof RefAcademicActivity) {
                $updates = ['is_active' => true];

                if (blank($existing->background_color) && $definition['default_color'] !== null) {
                    $updates['background_color'] = $definition['default_color'];
                }

                $existing->fill($updates);
                $existing->save();

                continue;
            }

            $code = $this->resolveNextCode($definition['preferred_code'], $usedCodes);
            $usedCodes[] = $code;

            RefAcademicActivity::query()->create([
                'code' => $code,
                'name' => $definition['name'],
                'background_color' => $definition['default_color'],
                'is_active' => true,
            ]);
        }
    }

    /**
     * Synchronize description and holiday flags on any previously seeded calendar entries.
     */
    private function backfillExistingCalendars(): void
    {
        $holidayActivityIds = RefAcademicActivity::query()
            ->whereIn('name', [
                RefAcademicActivity::NAME_ACADEMIC_HOLIDAY,
                RefAcademicActivity::NAME_NATIONAL_HOLIDAY,
            ])
            ->pluck('id')
            ->all();

        RefAcademicCalendar::query()->each(static function (RefAcademicCalendar $calendar) use ($holidayActivityIds): void {
            $dirty = false;

            if (blank($calendar->description) && filled($calendar->notes)) {
                $calendar->description = $calendar->notes;
                $dirty = true;
            }

            if (in_array($calendar->ref_academic_activity_id, $holidayActivityIds, true) && ! $calendar->is_holiday) {
                $calendar->is_holiday = true;
                $dirty = true;
            }

            if ($dirty) {
                $calendar->save();
            }
        });
    }

    /**
     * Seed the 6 sample calendar events for 20241 (2024 Ganjil) idempotently,
     * skipping gracefully if that period is not present.
     */
    private function seedSampleCalendarsFor2024Odd(): void
    {
        $period = AcademicPeriod::query()
            ->where('code', '20241')
            ->orWhere('name', '2024 Ganjil')
            ->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $activitiesByName = RefAcademicActivity::query()
            ->whereIn('name', ['PKL', 'Perkuliahan', 'Pembayaran', 'Orientasi Mahasiswa'])
            ->get()
            ->keyBy('name');

        $entries = [
            [
                'description' => 'Magang dan PPL',
                'start_date' => '2024-09-02',
                'end_date' => '2024-11-30',
                'activity_name' => 'PKL',
                'is_holiday' => false,
            ],
            [
                'description' => 'Pengisian Kartu Rencana Studi (KRS)',
                'start_date' => '2024-09-02',
                'end_date' => '2024-09-28',
                'activity_name' => 'Perkuliahan',
                'is_holiday' => false,
            ],
            [
                'description' => 'Registrasi Ulang Mahasiswa Baru',
                'start_date' => '2024-09-02',
                'end_date' => '2024-09-21',
                'activity_name' => 'Pembayaran',
                'is_holiday' => false,
            ],
            [
                'description' => 'Pengajuan Cuti',
                'start_date' => '2024-09-23',
                'end_date' => '2024-10-05',
                'activity_name' => 'Pembayaran',
                'is_holiday' => false,
            ],
            [
                'description' => 'Pengenalan Kehidupan Kampus bagi Mahasiswa Baru (PKKMB)',
                'start_date' => '2024-09-23',
                'end_date' => '2024-09-25',
                'activity_name' => 'Orientasi Mahasiswa',
                'is_holiday' => false,
            ],
            [
                'description' => 'Matrikulasi Mahasiswa Baru',
                'start_date' => '2024-09-26',
                'end_date' => '2024-09-28',
                'activity_name' => 'Orientasi Mahasiswa',
                'is_holiday' => false,
            ],
        ];

        foreach ($entries as $entry) {
            $activity = $activitiesByName->get($entry['activity_name']);

            if (! $activity instanceof RefAcademicActivity) {
                continue;
            }

            $existing = RefAcademicCalendar::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->where('ref_academic_activity_id', $activity->getKey())
                ->whereDate('start_date', $entry['start_date'])
                ->whereDate('end_date', $entry['end_date'])
                ->where('description', $entry['description'])
                ->first();

            $payload = [
                'ref_academic_period_id' => $period->getKey(),
                'ref_academic_activity_id' => $activity->getKey(),
                'start_date' => $entry['start_date'],
                'end_date' => $entry['end_date'],
                'description' => $entry['description'],
                'notes' => $entry['description'],
                'is_holiday' => $entry['is_holiday'],
                'is_active' => true,
            ];

            if ($existing instanceof RefAcademicCalendar) {
                $existing->fill($payload);
                $existing->save();
            } else {
                RefAcademicCalendar::query()->create($payload);
            }
        }
    }

    /**
     * Resolve a clean numeric code, preferring the requested code if unused.
     *
     * @param  list<string>  $usedCodes
     */
    private function resolveNextCode(?string $preferredCode, array $usedCodes): string
    {
        if ($preferredCode !== null && ! in_array($preferredCode, $usedCodes, true)) {
            return $preferredCode;
        }

        $nextNumber = 1;

        foreach ($usedCodes as $code) {
            if (ctype_digit($code)) {
                $nextNumber = max($nextNumber, (int) $code + 1);
            }
        }

        while (true) {
            $candidate = str_pad((string) $nextNumber, 2, '0', STR_PAD_LEFT);

            if (! in_array($candidate, $usedCodes, true)) {
                return $candidate;
            }

            $nextNumber++;
        }
    }
}
