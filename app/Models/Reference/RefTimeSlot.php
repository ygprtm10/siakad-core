<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for lecture time slots (Slot Waktu / ms-slotwaktu).
 * Automatically derives time_period (morning/afternoon/evening) from HH:MM slot_time on save.
 */
class RefTimeSlot extends Model
{
    use LogsActivity;

    public const PERIOD_MORNING = 'morning';

    public const PERIOD_AFTERNOON = 'afternoon';

    public const PERIOD_EVENING = 'evening';

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_time_slots';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'slot_time',
        'time_period',
    ];

    /**
     * Normalize slot_time to HH:MM and auto-derive time_period before saving.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $timeSlot): void {
            $normalized = self::normalizeSlotTime((string) $timeSlot->slot_time);
            $timeSlot->slot_time = $normalized;
            $timeSlot->time_period = self::deriveTimePeriod($normalized);
        });
    }

    /**
     * Normalize an HTML time string (HH:MM or HH:MM:SS) to canonical 5-character HH:MM format.
     */
    public static function normalizeSlotTime(string $slotTime): string
    {
        $trimmed = trim($slotTime);

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $trimmed, $matches) === 1) {
            return sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
        }

        return substr($trimmed, 0, 5);
    }

    /**
     * Derive the canonical time period bucket from an HH:MM time string.
     */
    public static function deriveTimePeriod(string $slotTime): string
    {
        $normalized = self::normalizeSlotTime($slotTime);

        if ($normalized < '12:00') {
            return self::PERIOD_MORNING;
        }

        if ($normalized < '18:00') {
            return self::PERIOD_AFTERNOON;
        }

        return self::PERIOD_EVENING;
    }

    /**
     * Get the localized label for a time_period bucket.
     */
    public static function periodLabel(?string $period): string
    {
        return match ($period) {
            self::PERIOD_MORNING => __('academic.lecture_references.time_slots.periods.morning'),
            self::PERIOD_AFTERNOON => __('academic.lecture_references.time_slots.periods.afternoon'),
            self::PERIOD_EVENING => __('academic.lecture_references.time_slots.periods.evening'),
            default => '-',
        };
    }

    /**
     * Configure activity logging options for time slots.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
