<?php

namespace App\Models\Admission;

use App\Enums\BroadcastDeliveryStatus;
use App\Enums\BroadcastRecipientType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks an individual applicant or prospective lead recipient attached to an SPMB broadcast.
 */
class AdmissionBroadcastRecipient extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'admission_broadcast_recipients';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_broadcast_id',
        'recipient_type',
        'recipient_id',
        'recipient_code',
        'recipient_name',
        'recipient_email',
        'delivery_status',
        'sent_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recipient_type' => BroadcastRecipientType::class,
            'recipient_id' => 'integer',
            'delivery_status' => BroadcastDeliveryStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /**
     * Get the parent broadcast record.
     *
     * @return BelongsTo<AdmissionBroadcast, $this>
     */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(AdmissionBroadcast::class, 'admission_broadcast_id');
    }

    /**
     * Resolve the recipient display identifier (registration code or numeric ID fallback).
     */
    public function getDisplayCodeAttribute(): string
    {
        return filled($this->recipient_code)
            ? (string) $this->recipient_code
            : (string) $this->recipient_id;
    }
}
