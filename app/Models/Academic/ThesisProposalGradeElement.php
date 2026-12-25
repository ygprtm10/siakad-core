<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for thesis proposal grade elements (Unsur Nilai Proposal)
 * backing SIM Akademik Perkuliahan > Proposal Tugas Akhir > Unsur Nilai (ms-refnilaiajuta).
 */
class ThesisProposalGradeElement extends Model
{
    use LogsActivity;

    protected $table = 'thesis_proposal_grade_elements';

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
        'code',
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
     * Grade composition rows referencing this element across education levels.
     *
     * @return HasMany<ThesisProposalGradeComponent, $this>
     */
    public function compositions(): HasMany
    {
        return $this->hasMany(ThesisProposalGradeComponent::class, 'thesis_proposal_grade_element_id');
    }
}
