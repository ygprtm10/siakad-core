<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Persisted Monitoring > Kurikulum OBE computation snapshot across study program curricula.
 */
class CurriculumObeSnapshot extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_obe_snapshots';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'duration_ms' => 0,
        'total_curricula' => 0,
        'obe_curricula_count' => 0,
        'non_obe_curricula_count' => 0,
        'obe_prodi_count' => 0,
        'total_prodi_count' => 0,
        'prodi_without_curriculum_count' => 0,
        'avg_readiness_score' => 0.00,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'computed_at',
        'computed_by',
        'computed_by_name',
        'duration_ms',
        'total_curricula',
        'obe_curricula_count',
        'non_obe_curricula_count',
        'obe_prodi_count',
        'total_prodi_count',
        'prodi_without_curriculum_count',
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
            'computed_at' => 'datetime',
            'computed_by' => 'integer',
            'duration_ms' => 'integer',
            'total_curricula' => 'integer',
            'obe_curricula_count' => 'integer',
            'non_obe_curricula_count' => 'integer',
            'obe_prodi_count' => 'integer',
            'total_prodi_count' => 'integer',
            'prodi_without_curriculum_count' => 'integer',
            'avg_readiness_score' => 'decimal:2',
            'summary_payload' => 'array',
        ];
    }

    /**
     * Configure activity logging options for OBE monitoring snapshots.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logOnly([
                'computed_at',
                'computed_by',
                'computed_by_name',
                'duration_ms',
                'total_curricula',
                'obe_curricula_count',
                'avg_readiness_score',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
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
     * Get per-curriculum computed metrics belonging to this snapshot.
     *
     * @return HasMany<CurriculumObeSnapshotItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CurriculumObeSnapshotItem::class, 'curriculum_obe_snapshot_id');
    }
}
