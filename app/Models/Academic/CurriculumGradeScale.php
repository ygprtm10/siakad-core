<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-curriculum and per-effective-period grading scale entry (Skala Nilai)
 * belonging to a StudyProgramCurriculum. A null ref_academic_period_id
 * represents "Periode Awal Kurikulum" (initial curriculum period).
 */
class CurriculumGradeScale extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_grade_scales';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_curriculum_id',
        'ref_academic_period_id',
        'grade',
        'grade_point',
        'min_score',
        'max_score',
        'description',
        'is_default',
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
            'grade_point' => 'decimal:2',
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Normalize grade letter and optional description prior to saving.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $scale): void {
            $scale->grade = trim((string) $scale->grade);

            $description = trim((string) ($scale->description ?? ''));
            $scale->description = $description !== '' ? $description : null;
        });
    }

    /**
     * Configure activity logging options for curriculum grade scales.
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
     * Get the owning study program curriculum header.
     *
     * @return BelongsTo<StudyProgramCurriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(StudyProgramCurriculum::class, 'study_program_curriculum_id');
    }

    /**
     * Get the optional effective academic period (null indicates initial curriculum period).
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }
}
