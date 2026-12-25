<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Examiner assignment pivot row for a ThesisProposalExam (Dosen Penguji 1..3).
 */
class ThesisProposalExamExaminer extends Model
{
    protected $table = 'thesis_proposal_exam_examiners';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_exam_id',
        'employee_id',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thesis_proposal_exam_id' => 'integer',
            'employee_id' => 'integer',
            'sort_order' => 'integer',
        ];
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
}
