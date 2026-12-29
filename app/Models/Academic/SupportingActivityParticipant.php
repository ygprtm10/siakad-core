<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student participant enrolled in a SupportingActivity (Peserta Kegiatan).
 */
class SupportingActivityParticipant extends Model
{
    use LogsActivity;

    protected $table = 'supporting_activity_participants';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_leader' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'supporting_activity_id',
        'student_id',
        'is_leader',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'supporting_activity_id' => 'integer',
            'student_id' => 'integer',
            'is_leader' => 'boolean',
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
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }
}
