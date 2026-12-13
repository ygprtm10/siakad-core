<?php

namespace App\Services\Admission;

use App\Models\Reference\RefExamRoom;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Idempotently generates or updates sequential SPMB exam rooms (e.g., 01..10 -> Ruang 01..Ruang 10).
 */
class ExamRoomGeneratorService
{
    /**
     * Generate sequential exam room records inside a single database transaction.
     *
     * @return array{created: int, updated: int, total: int}
     */
    public function generate(
        ?string $codePrefix,
        ?string $namePrefix,
        int $startNumber = 1,
        int $roomCount = 10,
        int $capacity = 20,
    ): array {
        $normalizedStart = max(1, $startNumber);
        $normalizedCount = max(1, $roomCount);
        $normalizedCapacity = max(1, $capacity);
        $endNumber = $normalizedStart + $normalizedCount - 1;
        $padLength = max(2, strlen((string) $endNumber));

        $cleanCodePrefix = trim((string) ($codePrefix ?? ''));
        $cleanNamePrefix = rtrim((string) ($namePrefix ?? ''));

        return DB::transaction(static function () use (
            $normalizedStart,
            $endNumber,
            $padLength,
            $cleanCodePrefix,
            $cleanNamePrefix,
            $normalizedCapacity,
        ): array {
            $created = 0;
            $updated = 0;

            for ($number = $normalizedStart; $number <= $endNumber; $number++) {
                $padded = str_pad((string) $number, $padLength, '0', STR_PAD_LEFT);
                $code = Str::substr($cleanCodePrefix.$padded, 0, 20);
                $name = Str::substr(
                    $cleanNamePrefix !== '' ? sprintf('%s %s', $cleanNamePrefix, $padded) : $padded,
                    0,
                    100,
                );

                /** @var RefExamRoom $room */
                $room = RefExamRoom::query()->updateOrCreate(
                    ['code' => $code],
                    [
                        'name' => $name,
                        'capacity' => $normalizedCapacity,
                    ],
                );

                if ($room->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'total' => $created + $updated,
            ];
        });
    }
}
