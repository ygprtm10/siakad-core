<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Unified thesis proposal component score backing both:
 * - Nilai Ujian (scorer_role = 'examiner', thesis_proposal_exam_id set)
 * - Nilai Akhir (scorer_role = 'supervisor', thesis_proposal_exam_id null)
 */
class ThesisProposalScore extends Model
{
    use LogsActivity;

    public const ROLE_EXAMINER = 'examiner';

    public const ROLE_SUPERVISOR = 'supervisor';

    protected $table = 'thesis_proposal_scores';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_id',
        'thesis_proposal_exam_id',
        'scorer_role',
        'employee_id',
        'thesis_proposal_grade_component_id',
        'score',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thesis_proposal_id' => 'integer',
            'thesis_proposal_exam_id' => 'integer',
            'employee_id' => 'integer',
            'thesis_proposal_grade_component_id' => 'integer',
            'score' => 'float',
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
     * @return BelongsTo<ThesisProposal, $this>
     */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(ThesisProposal::class, 'thesis_proposal_id');
    }

    /**
     * @return BelongsTo<ThesisProposalExam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalExam::class, 'thesis_proposal_exam_id');
    }

    /**
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<ThesisProposalGradeComponent, $this>
     */
    public function gradeComponent(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalGradeComponent::class, 'thesis_proposal_grade_component_id');
    }
}
