<?php

namespace App\Models\Academic;

use App\Models\Reference\RefClassroom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Scheduled exam session for a LectureClass (Jadwal Ujian: UTS, UAS, Susulan / Remedial, Ujian Praktikum).
 */
class LectureClassExam extends Model
{
    use LogsActivity;

    public const TYPE_UTS = 'uts';

    public const TYPE_UAS = 'uas';

    public const TYPE_REMEDIAL = 'remedial';

    public const TYPE_PRACTICUM = 'practicum';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_exams';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'group_number' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'exam_type',
        'group_number',
        'exam_date',
        'start_time',
        'end_time',
        'room_id',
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
            'group_number' => 'integer',
            'exam_date' => 'date',
            'room_id' => 'integer',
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
     * Get the owning lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the assigned exam classroom (Ruang Kuliah).
     *
     * @return BelongsTo<RefClassroom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'room_id');
    }

    /**
     * Get exam supervisors (Dosen Pengawas) ordered by sort_order ascending.
     *
     * @return BelongsToMany<Employee, $this>
     */
    public function supervisors(): BelongsToMany
    {
        return $this->belongsToMany(
            Employee::class,
            'lecture_class_exam_supervisors',
            'lecture_class_exam_id',
            'employee_id',
        )
            ->withoutUnitScope()
            ->withPivot(['id', 'sort_order'])
            ->withTimestamps()
            ->orderBy('lecture_class_exam_supervisors.sort_order')
            ->orderBy('lecture_class_exam_supervisors.id');
    }

    /**
     * Get generated exam participants ordered by seat number.
     *
     * @return HasMany<LectureClassExamParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(LectureClassExamParticipant::class, 'lecture_class_exam_id')
            ->orderBy('seat_number')
            ->orderBy('id');
    }

    /**
     * Format the exam room display label as "{code} - {name}".
     */
    public function getRoomDisplayLabelAttribute(): string
    {
        $room = $this->room;

        if (! $room instanceof RefClassroom) {
            return '-';
        }

        return sprintf('%s - %s', $room->code, $room->name);
    }

    /**
     * Format time interval as "HH:MM - HH:MM".
     */
    public function getTimeRangeAttribute(): string
    {
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        return ($start !== '' && $end !== '') ? sprintf('%s - %s', $start, $end) : '-';
    }
}
