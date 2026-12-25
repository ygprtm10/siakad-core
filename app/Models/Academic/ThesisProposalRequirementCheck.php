<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-proposal file/link submission and validation state for a ThesisProposalExamRequirement.
 */
class ThesisProposalRequirementCheck extends Model
{
    use LogsActivity;

    protected $table = 'thesis_proposal_requirement_checks';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_validated' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_id',
        'thesis_proposal_exam_requirement_id',
        'file_path',
        'link_url',
        'is_validated',
        'validated_at',
        'validated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thesis_proposal_id' => 'integer',
            'thesis_proposal_exam_requirement_id' => 'integer',
            'is_validated' => 'boolean',
            'validated_at' => 'date',
            'validated_by' => 'integer',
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
     * @return BelongsTo<ThesisProposalExamRequirement, $this>
     */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalExamRequirement::class, 'thesis_proposal_exam_requirement_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
