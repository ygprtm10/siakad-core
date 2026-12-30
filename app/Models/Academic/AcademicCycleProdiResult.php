<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-study-program stage scores and structured checkpoint evaluations
 * stored inside an AcademicCycleSnapshot.
 */
class AcademicCycleProdiResult extends Model
{
    public const STATUS_PASSED = 'Lolos';

    public const STATUS_NEEDS_ATTENTION = 'Perlu Perhatian';

    public const STATUS_NOT_ACHIEVED = 'Belum Tercapai';

    public const STATUS_BLOCKED = 'Tertahan';

    public const STATUS_NOT_YET_DUE = 'Belum Waktunya';

    public const STATUS_NO_DATA = 'Tanpa Data';

    /**
     * Canonical stage status list in report display order.
     *
     * @var list<string>
     */
    public const STAGE_STATUSES = [
        self::STATUS_PASSED,
        self::STATUS_NEEDS_ATTENTION,
        self::STATUS_NOT_ACHIEVED,
        self::STATUS_BLOCKED,
        self::STATUS_NOT_YET_DUE,
        self::STATUS_NO_DATA,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_cycle_prodi_results';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'curriculum_status' => self::STATUS_NO_DATA,
        'curriculum_score' => 0,
        'krs_status' => self::STATUS_NO_DATA,
        'krs_score' => 0,
        'lecture_status' => self::STATUS_NO_DATA,
        'lecture_score' => 0,
        'grading_status' => self::STATUS_NO_DATA,
        'grading_score' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'academic_cycle_snapshot_id',
        'study_program_id',
        'curriculum_status',
        'curriculum_score',
        'krs_status',
        'krs_score',
        'lecture_status',
        'lecture_score',
        'grading_status',
        'grading_score',
        'checkpoints',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'academic_cycle_snapshot_id' => 'integer',
            'study_program_id' => 'integer',
            'curriculum_score' => 'integer',
            'krs_score' => 'integer',
            'lecture_score' => 'integer',
            'grading_score' => 'integer',
            'checkpoints' => 'array',
        ];
    }

    /**
     * Get the owning snapshot header.
     *
     * @return BelongsTo<AcademicCycleSnapshot, $this>
     */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(AcademicCycleSnapshot::class, 'academic_cycle_snapshot_id');
    }

    /**
     * Get the evaluated study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }
}
