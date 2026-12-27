<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'invitations_per_participant' => 2,
        'seat_capacity' => 0,
        'persons_per_invitation' => 1,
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
        'invitations_per_participant',
        'seat_capacity',
        'persons_per_invitation',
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
            'invitations_per_participant' => 'integer',
            'seat_capacity' => 'integer',
            'persons_per_invitation' => 'integer',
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
     * Study programs assigned to this graduation ceremony group.
     *
     * @return BelongsToMany<StudyProgram, $this>
     */
    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(
            StudyProgram::class,
            'graduation_group_study_programs',
            'graduation_group_id',
            'study_program_id',
        )->withoutUnitScope()->withTimestamps();
    }

    /**
     * Graduation participants assigned to this ceremony group.
     *
     * @return HasMany<GraduationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(GraduationParticipant::class, 'graduation_group_id');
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
