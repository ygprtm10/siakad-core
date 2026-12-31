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
 * Latest persisted Monitoring > Persiapan KRS computation snapshot per academic period.
 */
class KrsMonitoringSnapshot extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'krs_monitoring_snapshots';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'duration_ms' => 0,
        'total_prodi_count' => 0,
        'ready_count' => 0,
        'less_ready_count' => 0,
        'not_ready_count' => 0,
        'avg_readiness_score' => 0.00,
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
        'total_prodi_count',
        'ready_count',
        'less_ready_count',
        'not_ready_count',
        'avg_readiness_score',
        'summary_payload',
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
            'total_prodi_count' => 'integer',
            'ready_count' => 'integer',
            'less_ready_count' => 'integer',
            'not_ready_count' => 'integer',
            'avg_readiness_score' => 'decimal:2',
            'summary_payload' => 'array',
        ];
    }

    /**
     * Configure activity logging options for KRS monitoring snapshots.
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
                'total_prodi_count',
                'ready_count',
                'less_ready_count',
                'not_ready_count',
                'avg_readiness_score',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the academic period associated with this snapshot.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the user who triggered this snapshot refresh.
     *
     * @return BelongsTo<User, $this>
     */
    public function computedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'computed_by');
    }

    /**
     * Get per-study-program computed metrics belonging to this snapshot.
     *
     * @return HasMany<KrsMonitoringSnapshotItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(KrsMonitoringSnapshotItem::class, 'krs_monitoring_snapshot_id');
    }
}
