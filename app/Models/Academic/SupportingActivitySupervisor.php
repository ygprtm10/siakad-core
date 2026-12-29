<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Academic or field supervisor assigned to a SupportingActivity (Pembimbing).
 */
class SupportingActivitySupervisor extends Model
{
    use LogsActivity;

    public const TYPE_ACADEMIC = 'academic';

    public const TYPE_FIELD = 'field';

    protected $table = 'supporting_activity_supervisors';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'supervisor_type' => self::TYPE_ACADEMIC,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'supporting_activity_id',
        'supervisor_type',
        'employee_id',
        'name',
        'phone',
        'email',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'supporting_activity_id' => 'integer',
            'employee_id' => 'integer',
            'sort_order' => 'integer',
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
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * @return HasMany<SupportingActivityLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SupportingActivityLog::class, 'supporting_activity_supervisor_id');
    }
}
