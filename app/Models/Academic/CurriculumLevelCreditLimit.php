<?php

namespace App\Models\Academic;

use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefUniversityEducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * University/education-level Credit Limit (Batas SKS) rule scoped to a Curriculum Year
 * and University Education Level, defining allowed maximum KRS credits per IPS bracket.
 */
class CurriculumLevelCreditLimit extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_level_credit_limits';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'curriculum_year',
        'education_level_id',
        'min_ips',
        'max_ips',
        'max_credits',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'education_level_id' => 'integer',
            'min_ips' => 'decimal:2',
            'max_ips' => 'decimal:2',
            'max_credits' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the owning university education level (Jenjang Pendidikan).
     *
     * @return BelongsTo<RefUniversityEducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(RefUniversityEducationLevel::class, 'education_level_id');
    }

    /**
     * Get the matching master curriculum year record.
     *
     * @return BelongsTo<RefCurriculumYear, $this>
     */
    public function curriculumYearRecord(): BelongsTo
    {
        return $this->belongsTo(RefCurriculumYear::class, 'curriculum_year', 'year');
    }
}
