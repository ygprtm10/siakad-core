<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master exam requirement checklist item scoped to a ThesisProposalStage (e.g. Sidang Proposal).
 */
class ThesisProposalExamRequirement extends Model
{
    use LogsActivity;

    protected $table = 'thesis_proposal_exam_requirements';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_required' => true,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_stage_id',
        'name',
        'description',
        'is_required',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thesis_proposal_stage_id' => 'integer',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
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
     * @return BelongsTo<ThesisProposalStage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalStage::class, 'thesis_proposal_stage_id');
    }

    /**
     * @return HasMany<ThesisProposalRequirementCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(ThesisProposalRequirementCheck::class, 'thesis_proposal_exam_requirement_id');
    }
}
