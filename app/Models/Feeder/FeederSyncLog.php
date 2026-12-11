<?php

namespace App\Models\Feeder;

use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\FeederSyncDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records a single Neo Feeder API sync attempt including raw payloads, responses, and translated errors.
 */
class FeederSyncLog extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'feeder_sync_logs';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sync_batch_id',
        'batch_id',
        'entity_type',
        'entity_id',
        'local_model_type',
        'action',
        'direction',
        'status',
        'raw_payload',
        'raw_response',
        'error_code',
        'raw_error_message',
        'translated_message_key',
        'translated_message',
        'synced_at',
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
            'entity_id' => 'integer',
            'direction' => FeederSyncDirection::class,
            'status' => FeederLogStatus::class,
            'raw_payload' => 'array',
            'raw_response' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Get the parent sync batch record.
     *
     * @return BelongsTo<FeederSyncBatch, $this>
     */
    public function syncBatch(): BelongsTo
    {
        return $this->belongsTo(FeederSyncBatch::class, 'sync_batch_id');
    }
}
