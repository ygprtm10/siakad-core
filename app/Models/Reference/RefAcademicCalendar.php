<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for academic calendar schedules (Kalender Akademik / ms-kalender).
 */
class RefAcademicCalendar extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_academic_calendars';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_holiday' => false,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'ref_academic_activity_id',
        'start_date',
        'end_date',
        'description',
        'notes',
        'is_holiday',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_holiday' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Keep description and legacy notes synchronized so all callers read consistent text.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $calendar): void {
            if ($calendar->isDirty('description')) {
                $calendar->notes = $calendar->description;
            } elseif ($calendar->isDirty('notes') && blank($calendar->description)) {
                $calendar->description = $calendar->notes;
            }
        });
    }

    /**
     * Configure activity logging options for academic calendars.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the academic period this calendar entry belongs to.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the academic activity scheduled by this calendar entry.
     *
     * @return BelongsTo<RefAcademicActivity, $this>
     */
    public function academicActivity(): BelongsTo
    {
        return $this->belongsTo(RefAcademicActivity::class, 'ref_academic_activity_id');
    }

    /**
     * Canonical relation alias to the linked academic activity.
     *
     * @return BelongsTo<RefAcademicActivity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(RefAcademicActivity::class, 'ref_academic_activity_id');
    }

    /**
     * Resolve display description with graceful fallback to legacy notes.
     */
    public function getResolvedDescriptionAttribute(): string
    {
        return (string) ($this->description ?? $this->notes ?? '');
    }
}
