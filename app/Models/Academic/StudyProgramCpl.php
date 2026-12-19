<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master Program Learning Outcome (CPL — Capaian Pembelajaran Lulusan) scoped per study program
 * and curriculum year, ready for Manajemen Capaian and course CPL mapping.
 */
class StudyProgramCpl extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'study_program_cpls';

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
        'study_program_id',
        'curriculum_year',
        'code',
        'description_id',
        'description_en',
        'category',
        'university_cpl_id',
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
            'university_cpl_id' => 'integer',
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
     * Get the owning study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the mapped master university CPL (CPL Umum), if any.
     *
     * @return BelongsTo<UniversityCpl, $this>
     */
    public function universityCpl(): BelongsTo
    {
        return $this->belongsTo(UniversityCpl::class, 'university_cpl_id');
    }

    /**
     * Get performance indicators (IK) under this CPL ordered by sort_order and code.
     *
     * @return HasMany<StudyProgramCplIndicator, $this>
     */
    public function indicators(): HasMany
    {
        return $this->hasMany(StudyProgramCplIndicator::class, 'study_program_cpl_id')
            ->orderBy('sort_order')
            ->orderBy('code');
    }

    /**
     * Get course mappings referencing this CPL.
     *
     * @return HasMany<CourseCplMapping, $this>
     */
    public function courseMappings(): HasMany
    {
        return $this->hasMany(CourseCplMapping::class, 'study_program_cpl_id');
    }
}
