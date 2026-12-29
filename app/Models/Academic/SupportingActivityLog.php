<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Activity log entry (Rincian Kegiatan) recorded under a SupportingActivity
 * with supporting links and file attachments.
 */
class SupportingActivityLog extends Model
{
    use LogsActivity;

    protected $table = 'supporting_activity_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'supporting_activity_id',
        'supporting_activity_supervisor_id',
        'author_user_id',
        'author_name',
        'activity_date',
        'topic',
        'description',
        'supporting_links',
        'supporting_attachments',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'supporting_activity_id' => 'integer',
            'supporting_activity_supervisor_id' => 'integer',
            'author_user_id' => 'integer',
            'activity_date' => 'date',
            'supporting_links' => 'array',
            'supporting_attachments' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<SupportingActivity, $this>
     */
    public function supportingActivity(): BelongsTo
    {
        return $this->belongsTo(SupportingActivity::class, 'supporting_activity_id');
    }

    /**
     * @return BelongsTo<SupportingActivitySupervisor, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(SupportingActivitySupervisor::class, 'supporting_activity_supervisor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
