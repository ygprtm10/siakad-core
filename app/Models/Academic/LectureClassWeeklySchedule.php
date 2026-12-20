<?php

namespace App\Models\Academic;

use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefMeetingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Weekly schedule slot belonging to a LectureClass (Jadwal Mingguan).
 */
class LectureClassWeeklySchedule extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_weekly_schedules';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'learning_method' => LectureClass::LEARNING_METHOD_OFFLINE,
        'sort_order' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'day_of_week',
        'start_time',
        'end_time',
        'meeting_type_id',
        'learning_method',
        'room_id',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_id' => 'integer',
            'day_of_week' => 'integer',
            'meeting_type_id' => 'integer',
            'room_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the parent lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the meeting type reference (Jenis Pertemuan).
     *
     * @return BelongsTo<RefMeetingType, $this>
     */
    public function meetingType(): BelongsTo
    {
        return $this->belongsTo(RefMeetingType::class, 'meeting_type_id');
    }

    /**
     * Get the classroom reference (Ruang Kuliah).
     *
     * @return BelongsTo<RefClassroom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'room_id');
    }
}
