<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit and monitoring log for LectureClass batch operations
 * (Import Jadwal Perkuliahan and Sync Tanggal Perkuliahan).
 */
class LectureClassBatchLog extends Model
{
    public const IMPORT_SCHEDULE = 'import_schedule';

    public const SYNC_DATES = 'sync_dates';

    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_batch_logs';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'total_count' => 0,
        'success_count' => 0,
        'skipped_count' => 0,
        'failed_count' => 0,
        'status' => self::STATUS_COMPLETED,
        'duration_ms' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'ref_academic_period_id',
        'study_program_id',
        'curriculum_year',
        'user_id',
        'total_count',
        'success_count',
        'skipped_count',
        'failed_count',
        'status',
        'notes',
        'error_details',
        'duration_ms',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'study_program_id' => 'integer',
            'user_id' => 'integer',
            'total_count' => 'integer',
            'success_count' => 'integer',
            'skipped_count' => 'integer',
            'failed_count' => 'integer',
            'error_details' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * Get the associated academic period.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the associated study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the user who triggered this batch run.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
