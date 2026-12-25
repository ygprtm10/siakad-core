<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master stage reference for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Tahap Proposal (ms-reftahapajuta).
 */
class ThesisProposalStage extends Model
{
    use LogsActivity;

    protected $table = 'thesis_proposal_stages';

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
        'name',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
     * @return HasMany<ThesisProposalExamRequirement, $this>
     */
    public function examRequirements(): HasMany
    {
        return $this->hasMany(ThesisProposalExamRequirement::class, 'thesis_proposal_stage_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
