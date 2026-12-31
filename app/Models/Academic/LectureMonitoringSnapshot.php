<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Persisted monitoring snapshot for SIM Akademik Monitoring > Perkuliahan,
 * storing period-level refresh timestamps, executive summary payload, and
 * linked per-study-program and per-lecturer snapshot item rows.
 */
class LectureMonitoringSnapshot extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_monitoring_snapshots';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'unit_key',
        'curriculum_year',
        'lecture_system_id',
        'is_period_snapshot',
        'summary_payload',
        'refreshed_by',
        'refreshed_at',
        'computed_at',
        'computed_by',
        'computed_by_name',
        'duration_ms',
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
            'lecture_system_id' => 'integer',
            'is_period_snapshot' => 'boolean',
            'summary_payload' => 'array',
            'refreshed_by' => 'integer',
            'refreshed_at' => 'datetime',
            'computed_at' => 'datetime',
            'computed_by' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * Get the owning academic period.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the optional filtered lecture system.
     *
     * @return BelongsTo<RefLearningSystem, $this>
     */
    public function lectureSystem(): BelongsTo
    {
        return $this->belongsTo(RefLearningSystem::class, 'lecture_system_id');
    }

    /**
     * Get the user who last refreshed this monitoring snapshot.
     *
     * @return BelongsTo<User, $this>
     */
    public function refreshedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refreshed_by');
    }

    /**
     * Get the user who computed this period monitoring snapshot.
     *
     * @return BelongsTo<User, $this>
     */
    public function computedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'computed_by');
    }

    /**
     * Get per-study-program lecture & grading snapshot items.
     *
     * @return HasMany<LectureMonitoringProdiItem, $this>
     */
    public function prodiItems(): HasMany
    {
        return $this->hasMany(LectureMonitoringProdiItem::class, 'lecture_monitoring_snapshot_id');
    }

    /**
     * Get per-lecturer activity snapshot items.
     *
     * @return HasMany<LectureMonitoringLecturerItem, $this>
     */
    public function lecturerItems(): HasMany
    {
        return $this->hasMany(LectureMonitoringLecturerItem::class, 'lecture_monitoring_snapshot_id');
    }
}
