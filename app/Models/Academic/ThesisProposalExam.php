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
 * Thesis proposal exam schedule (Jadwal Ujian) integrated with Monitoring Ruang.
 */
class ThesisProposalExam extends Model
{
    use LogsActivity;

    public const ROOM_TYPE_OFFLINE = 'offline';

    public const ROOM_TYPE_ONLINE = 'online';

    protected $table = 'thesis_proposal_exams';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_retake' => false,
        'room_type' => self::ROOM_TYPE_OFFLINE,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_id',
        'thesis_proposal_stage_id',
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
            'thesis_proposal_id' => 'integer',
            'thesis_proposal_stage_id' => 'integer',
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
     * @return BelongsTo<ThesisProposal, $this>
     */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(ThesisProposal::class, 'thesis_proposal_id');
    }

    /**
     * @return BelongsTo<ThesisProposalStage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalStage::class, 'thesis_proposal_stage_id');
    }

    /**
     * @return BelongsTo<RefClassroom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'room_id');
    }

    /**
     * @return HasMany<ThesisProposalExamExaminer, $this>
     */
    public function examExaminers(): HasMany
    {
        return $this->hasMany(ThesisProposalExamExaminer::class, 'thesis_proposal_exam_id')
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
            'thesis_proposal_exam_examiners',
            'thesis_proposal_exam_id',
            'employee_id',
        )
            ->withoutUnitScope()
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * @return HasMany<ThesisProposalScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(ThesisProposalScore::class, 'thesis_proposal_exam_id');
    }
}
