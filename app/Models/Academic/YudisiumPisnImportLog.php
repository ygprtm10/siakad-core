<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit log row for each PISN Excel import run, powering the
 * "Daftar Proses Impor PISN" modal on Daftar Yudisium / Tambah Peserta.
 */
class YudisiumPisnImportLog extends Model
{
    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $table = 'yudisium_pisn_import_logs';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'duration_seconds' => 0,
        'total_rows' => 0,
        'success_count' => 0,
        'failed_count' => 0,
        'status' => self::STATUS_COMPLETED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'yudisium_period_id',
        'unit_key',
        'started_at',
        'finished_at',
        'duration_seconds',
        'total_rows',
        'success_count',
        'failed_count',
        'status',
        'notes',
        'error_details',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'yudisium_period_id' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_seconds' => 'integer',
            'total_rows' => 'integer',
            'success_count' => 'integer',
            'failed_count' => 'integer',
            'error_details' => 'array',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<YudisiumPeriod, $this>
     */
    public function yudisiumPeriod(): BelongsTo
    {
        return $this->belongsTo(YudisiumPeriod::class, 'yudisium_period_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
