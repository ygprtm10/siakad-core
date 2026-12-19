<?php

namespace App\Models\Academic;

use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefUniversityEducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * University/education-level Academic Evaluation Rule (Aturan Evaluasi) scoped to
 * a Curriculum Year and University Education Level, defining minimum cumulative credits
 * and minimum GPA thresholds per evaluation semester.
 */
class CurriculumLevelEvaluationRule extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_level_evaluation_rules';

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
        'semester',
        'min_total_credits',
        'min_gpa',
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
            'semester' => 'integer',
            'min_total_credits' => 'integer',
            'min_gpa' => 'decimal:2',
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
