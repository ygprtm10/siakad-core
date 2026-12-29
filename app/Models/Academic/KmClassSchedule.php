<?php

namespace App\Models\Academic;

use App\Models\Reference\RefClassroom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Weekly schedule slot (Jadwal ke-1..ke-4) belonging to a Kampus Berdampak class.
 */
class KmClassSchedule extends Model
{
    use LogsActivity;

    public const MEETING_KULIAH = 'kuliah';

    public const MEETING_PRAKTIKUM = 'praktikum';

    public const MEETING_RESPONSI = 'responsi';

    public const MEETING_SEMINAR = 'seminar';

    public const METHOD_OFFLINE = 'offline';

    public const METHOD_ONLINE = 'online';

    public const METHOD_HYBRID = 'hybrid';

    /**
     * The table associated with the model.
     */
    protected $table = 'km_class_schedules';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'km_class_id',
        'slot_number',
        'day_of_week',
        'start_time',
        'end_time',
        'meeting_type',
        'learning_method',
        'room_id',
        'room_name',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'km_class_id' => 'integer',
            'slot_number' => 'integer',
            'day_of_week' => 'integer',
            'room_id' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for class schedules.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the owning Kampus Berdampak class.
     *
     * @return BelongsTo<KmClass, $this>
     */
    public function kmClass(): BelongsTo
    {
        return $this->belongsTo(KmClass::class, 'km_class_id')->withoutUnitScope();
    }

    /**
     * Get the optional master classroom reference.
     *
     * @return BelongsTo<RefClassroom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'room_id');
    }

    /**
     * Resolve localized weekday label.
     */
    public function getDayLabelAttribute(): ?string
    {
        if ($this->day_of_week === null) {
            return null;
        }

        $key = 'kampus_berdampak.days.'.$this->day_of_week;
        $translated = __($key);

        return $translated !== $key ? $translated : null;
    }

    /**
     * Format single-line summary such as "Senin, 08:00-10:30 (R.101)".
     */
    public function getFormattedScheduleAttribute(): ?string
    {
        if ($this->day_of_week === null && blank($this->start_time)) {
            return null;
        }

        $parts = [];
        if (filled($this->day_label)) {
            $parts[] = $this->day_label;
        }

        if (filled($this->start_time) || filled($this->end_time)) {
            $parts[] = trim(sprintf('%s - %s', (string) ($this->start_time ?? ''), (string) ($this->end_time ?? '')), ' -');
        }

        $line = implode(', ', $parts);
        $roomLabel = filled($this->room_name)
            ? (string) $this->room_name
            : ($this->room?->name ?: null);

        if (filled($roomLabel)) {
            $line = trim($line.' @ '.$roomLabel);
        }

        return $line !== '' ? $line : null;
    }
}
