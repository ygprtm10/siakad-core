<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Latest persisted Monitoring > Siklus Akademik computation snapshot per academic period.
 */
class AcademicCycleSnapshot extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_cycle_snapshots';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'duration_ms' => 0,
        'pddikti_reported_count' => 0,
        'pddikti_total_akm_count' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'computed_at',
        'computed_by',
        'computed_by_name',
        'duration_ms',
        'semester_start_date',
        'semester_end_date',
        'pddikti_prev_period_name',
        'pddikti_close_date',
        'pddikti_reported_count',
        'pddikti_total_akm_count',
        'pddikti_by_prodi',
        'stage_summaries',
        'deadlines',
        'executive_summary',
        'top_issues',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'computed_at' => 'datetime',
            'computed_by' => 'integer',
            'duration_ms' => 'integer',
            'semester_start_date' => 'date',
            'semester_end_date' => 'date',
            'pddikti_close_date' => 'date',
            'pddikti_reported_count' => 'integer',
            'pddikti_total_akm_count' => 'integer',
            'pddikti_by_prodi' => 'array',
            'stage_summaries' => 'array',
            'deadlines' => 'array',
            'executive_summary' => 'array',
            'top_issues' => 'array',
        ];
    }

    /**
     * Configure activity logging options for cycle monitoring snapshots.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logOnly([
                'ref_academic_period_id',
                'computed_at',
                'computed_by',
                'computed_by_name',
                'duration_ms',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the academic period evaluated by this snapshot.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the user who triggered this snapshot computation.
     *
     * @return BelongsTo<User, $this>
     */
    public function computedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'computed_by');
    }

    /**
     * Get per-study-program monitoring results belonging to this snapshot.
     *
     * @return HasMany<AcademicCycleProdiResult, $this>
     */
    public function prodiResults(): HasMany
    {
        return $this->hasMany(AcademicCycleProdiResult::class, 'academic_cycle_snapshot_id');
    }
}
