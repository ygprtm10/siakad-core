<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Thesis proposal supervision session (Bimbingan Proposal) belonging to a ThesisProposal.
 */
class ThesisProposalSupervision extends Model
{
    use LogsActivity;

    protected $table = 'thesis_proposal_supervisions';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'supervision_number' => 1,
        'is_approved' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_proposal_id',
        'employee_id',
        'supervision_number',
        'supervision_date',
        'topic',
        'discussion',
        'is_approved',
        'approved_at',
        'supporting_links',
        'supporting_attachments',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thesis_proposal_id' => 'integer',
            'employee_id' => 'integer',
            'supervision_number' => 'integer',
            'supervision_date' => 'date',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'supporting_links' => 'array',
            'supporting_attachments' => 'array',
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
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * @return HasMany<ThesisProposalConsultationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ThesisProposalConsultationMessage::class, 'thesis_proposal_supervision_id')
            ->orderBy('sent_at')
            ->orderBy('id');
    }
}
