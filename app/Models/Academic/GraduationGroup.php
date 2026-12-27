<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Ceremony session/group (Kelompok Wisuda) belonging to a GraduationPeriod.
 */
class GraduationGroup extends Model
{
    use LogsActivity;

    protected $table = 'graduation_groups';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quota' => 0,
        'participants_count' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'graduation_period_id',
        'name',
        'ceremony_date',
        'venue',
        'start_time',
        'end_time',
        'quota',
        'participants_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'graduation_period_id' => 'integer',
            'ceremony_date' => 'date',
            'quota' => 'integer',
            'participants_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<GraduationPeriod, $this>
     */
    public function graduationPeriod(): BelongsTo
    {
        return $this->belongsTo(GraduationPeriod::class, 'graduation_period_id');
    }

    /**
     * Formatted ceremony time window ("08:00 - 12:00") or "-" when unset.
     */
    public function getTimeDisplayAttribute(): string
    {
        $start = trim((string) ($this->start_time ?? ''));
        $end = trim((string) ($this->end_time ?? ''));

        if ($start !== '' && $end !== '') {
            return sprintf('%s - %s', $start, $end);
        }

        if ($start !== '') {
            return $start;
        }

        return $end !== '' ? $end : '-';
    }

    /**
     * Formatted localized ceremony date or "-" when unset.
     */
    public function getFormattedCeremonyDateAttribute(): string
    {
        if ($this->ceremony_date === null) {
            return '-';
        }

        return $this->ceremony_date->locale(app()->getLocale())->translatedFormat('j F Y');
    }
}
