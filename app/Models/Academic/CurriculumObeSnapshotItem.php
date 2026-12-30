<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-curriculum computed OBE readiness metrics & grade distribution stored within a snapshot.
 */
class CurriculumObeSnapshotItem extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_obe_snapshot_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'curriculum_obe_snapshot_id',
        'study_program_curriculum_id',
        'row_metrics',
        'grade_distribution',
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
            'curriculum_obe_snapshot_id' => 'integer',
            'study_program_curriculum_id' => 'integer',
            'row_metrics' => 'array',
            'grade_distribution' => 'array',
            'computed_at' => 'datetime',
        ];
    }

    /**
     * Get the parent OBE monitoring snapshot.
     *
     * @return BelongsTo<CurriculumObeSnapshot, $this>
     */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(CurriculumObeSnapshot::class, 'curriculum_obe_snapshot_id');
    }

    /**
     * Get the evaluated study program curriculum.
     *
     * @return BelongsTo<StudyProgramCurriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(StudyProgramCurriculum::class, 'study_program_curriculum_id');
    }
}
