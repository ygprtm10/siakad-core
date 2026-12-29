<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student supporting activity record (KKN, PKL/KP, PKM, Competition, Student Activities)
 * powering SIM Akademik Perkuliahan > Kegiatan Pendukung (slug: list-kkn).
 */
class SupportingActivity extends Model
{
    use LogsActivity;

    public const TYPE_KKN = 'A01';

    public const TYPE_INTERNSHIP = 'A02';

    public const TYPE_PKM = 'A13';

    public const TYPE_COMPETITION = 'A14';

    public const TYPE_STUDENT_ACTIVITY = 'A15';

    protected $table = 'supporting_activities';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'unit_key',
        'unit_label',
        'activity_type_code',
        'name',
        'name_en',
        'group_name',
        'institution_name',
        'institution_address',
        'start_date',
        'end_date',
        'sk_number',
        'sk_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'sk_date' => 'date',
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
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return BelongsToMany<StudyProgram, $this>
     */
    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(
            StudyProgram::class,
            'supporting_activity_study_programs',
            'supporting_activity_id',
            'study_program_id',
        )
            ->withoutUnitScope()
            ->withTimestamps();
    }

    /**
     * @return HasMany<SupportingActivityParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(SupportingActivityParticipant::class, 'supporting_activity_id');
    }

    /**
     * @return HasMany<SupportingActivitySupervisor, $this>
     */
    public function supervisors(): HasMany
    {
        return $this->hasMany(SupportingActivitySupervisor::class, 'supporting_activity_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<SupportingActivityLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SupportingActivityLog::class, 'supporting_activity_id')
            ->orderByDesc('activity_date')
            ->orderByDesc('id');
    }
}
