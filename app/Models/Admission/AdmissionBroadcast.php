<?php

namespace App\Models\Admission;

use App\Enums\AdmissionBroadcastStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Stores SPMB broadcast announcements targeted to applicants and prospective leads.
 */
class AdmissionBroadcast extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_broadcasts';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'body',
        'send_email',
        'status',
        'total_recipients',
        'sent_count',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'send_email' => 'boolean',
            'status' => AdmissionBroadcastStatus::class,
            'total_recipients' => 'integer',
            'sent_count' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for admission broadcasts.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the administrator who created this broadcast.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all recipients assigned to this broadcast.
     *
     * @return HasMany<AdmissionBroadcastRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(AdmissionBroadcastRecipient::class, 'admission_broadcast_id');
    }
}
