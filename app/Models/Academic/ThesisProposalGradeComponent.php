<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Weighted grade component master for thesis proposal assessments.
 * Powers Nilai Ujian & Nilai Akhir today, and future Unsur Nilai / Komposisi Nilai menus.
 */
class ThesisProposalGradeComponent extends Model
{
    use LogsActivity;

    protected $table = 'thesis_proposal_grade_components';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
        'weight' => 0.00,
        'sort_order' => 1,
        'is_active' => true,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'thesis_type',
        'code',
        'name',
        'weight',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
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
     * @return HasMany<ThesisProposalScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(ThesisProposalScore::class, 'thesis_proposal_grade_component_id');
    }
}
