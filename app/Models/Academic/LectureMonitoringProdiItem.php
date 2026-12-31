<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-study-program persisted lecture and grading monitoring metrics belonging
 * to a LectureMonitoringSnapshot.
 */
class LectureMonitoringProdiItem extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_monitoring_prodi_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_monitoring_snapshot_id',
        'study_program_id',
        'lecture_metrics',
        'grading_metrics',
        'computed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_monitoring_snapshot_id' => 'integer',
            'study_program_id' => 'integer',
            'lecture_metrics' => 'array',
            'grading_metrics' => 'array',
            'computed_at' => 'datetime',
        ];
    }

    /**
     * Get the owning monitoring snapshot.
     *
     * @return BelongsTo<LectureMonitoringSnapshot, $this>
     */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(LectureMonitoringSnapshot::class, 'lecture_monitoring_snapshot_id');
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
}
