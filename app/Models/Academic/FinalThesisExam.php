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
 * Final thesis exam schedule (Jadwal Ujian) and score-history attempt record
 * integrated with Monitoring Ruang (Ujian TA).
 */
class FinalThesisExam extends Model
{
    use LogsActivity;

    public const ROOM_TYPE_OFFLINE = 'offline';

    public const ROOM_TYPE_ONLINE = 'online';

    protected $table = 'final_thesis_exams';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'attempt_number' => 1,
        'is_retake' => false,
        'room_type' => self::ROOM_TYPE_OFFLINE,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_id',
        'stage_name',
        'attempt_number',
        'is_retake',
        'room_type',
        'exam_date',
        'start_time',
        'end_time',
        'room_id',
        'meeting_url',
        'examiner_notes',
        'supervisor_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_id' => 'integer',
            'attempt_number' => 'integer',
            'is_retake' => 'boolean',
            'exam_date' => 'date',
            'room_id' => 'integer',
            'examiner_notes' => 'array',
            'supervisor_notes' => 'array',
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
     * Formatted start-end time range (e.g. 09:00 - 11:00).
     */
    public function getTimeRangeAttribute(): string
    {
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        if ($start === '' && $end === '') {
            return '-';
        }

        return trim($start.' - '.$end, ' -');
    }

    /**
     * @return BelongsTo<FinalThesis, $this>
     */
    public function finalThesis(): BelongsTo
    {
        return $this->belongsTo(FinalThesis::class, 'final_thesis_id');
    }

    /**
     * @return BelongsTo<RefClassroom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'room_id');
    }

    /**
     * @return HasMany<FinalThesisExamExaminer, $this>
     */
    public function examExaminers(): HasMany
    {
        return $this->hasMany(FinalThesisExamExaminer::class, 'final_thesis_exam_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return BelongsToMany<Lecturer, $this>
     */
    public function examiners(): BelongsToMany
    {
        return $this->belongsToMany(
            Lecturer::class,
            'final_thesis_exam_examiners',
            'final_thesis_exam_id',
            'employee_id',
        )
            ->withoutUnitScope()
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * @return HasMany<FinalThesisStageScore, $this>
     */
    public function stageScores(): HasMany
    {
        return $this->hasMany(FinalThesisStageScore::class, 'final_thesis_exam_id');
    }
}
