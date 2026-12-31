<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-study-program computed KRS readiness metrics and 4-tab detail payload within a snapshot.
 */
class KrsMonitoringSnapshotItem extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'krs_monitoring_snapshot_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'krs_monitoring_snapshot_id',
        'study_program_id',
        'row_metrics',
        'detail_payload',
        'computed_at',
    ];

    /**
     * Get the parent KRS monitoring snapshot.
     *
     * @return BelongsTo<KrsMonitoringSnapshot, $this>
     */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(KrsMonitoringSnapshot::class, 'krs_monitoring_snapshot_id');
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

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'krs_monitoring_snapshot_id' => 'integer',
            'study_program_id' => 'integer',
            'row_metrics' => 'array',
            'detail_payload' => 'array',
            'computed_at' => 'datetime',
        ];
    }
}
