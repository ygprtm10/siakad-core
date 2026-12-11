<?php

namespace App\Models\Feeder;

use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\FeederSyncDirection;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Tracks a Neo Feeder pull or queued push synchronization batch run and aggregate counters.
 */
class FeederSyncBatch extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'feeder_sync_batches';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'laravel_batch_id',
        'academic_period_id',
        'entity_type',
        'direction',
        'total_records',
        'success_count',
        'failed_count',
        'skipped_count',
        'status',
        'triggered_by',
        'started_at',
        'finished_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entity_type' => FeederEntityType::class,
            'direction' => FeederSyncDirection::class,
            'status' => FeederBatchStatus::class,
            'total_records' => 'integer',
            'success_count' => 'integer',
            'failed_count' => 'integer',
            'skipped_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for feeder sync batches.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('feeder')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Finalize a batch record based on its recorded success and failure counts.
     */
    public static function finalizeBatch(int $syncBatchId): void
    {
        $batch = self::query()->find($syncBatchId);

        if ($batch === null) {
            return;
        }

        $status = $batch->failed_count > 0
            ? ($batch->success_count > 0 ? FeederBatchStatus::CompletedWithErrors : FeederBatchStatus::Failed)
            : FeederBatchStatus::Completed;

        $batch->forceFill([
            'status' => $status,
            'finished_at' => now(),
        ])->save();
    }

    /**
     * Get the academic period associated with this sync batch, if any.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the operator user who triggered this sync batch.
     *
     * @return BelongsTo<User, $this>
     */
    public function triggerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * Get individual sync log rows belonging to this batch.
     *
     * @return HasMany<FeederSyncLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(FeederSyncLog::class, 'sync_batch_id');
    }
}
