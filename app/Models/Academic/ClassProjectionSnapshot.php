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
 * Latest persisted Proyeksi Kelas computation snapshot per (ref_academic_period_id, curriculum_year).
 */
class ClassProjectionSnapshot extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'class_projection_snapshots';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'duration_ms' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'curriculum_year',
        'computed_at',
        'computed_by',
        'computed_by_name',
        'duration_ms',
        'prodi_readiness',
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
            'prodi_readiness' => 'array',
            'summary_payload' => 'array',
        ];
    }

    /**
     * Configure activity logging options for class projection snapshots.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logOnly([
                'ref_academic_period_id',
                'curriculum_year',
                'computed_at',
                'computed_by',
                'computed_by_name',
                'duration_ms',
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
     * Get per-course projection item rows belonging to this snapshot.
     *
     * @return HasMany<ClassProjectionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ClassProjectionItem::class, 'class_projection_snapshot_id');
    }
}
