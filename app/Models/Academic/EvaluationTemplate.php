<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Evaluation Template header (Template Evaluasi) scoped per Study Program,
 * Curriculum Year, and Course Type under Perkuliahan > Manajemen Kurikulum.
 */
class EvaluationTemplate extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'evaluation_templates';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_id',
        'curriculum_year',
        'course_type_id',
    ];

    /**
     * Normalize curriculum_year cleanly before persistence.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $template): void {
            $year = trim((string) ($template->curriculum_year ?? ''));
            $template->curriculum_year = $year !== '' ? $year : '2026';
        });
    }

    /**
     * Configure activity logging options for evaluation templates.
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
     * Get the associated course type (Jenis Mata Kuliah).
     *
     * @return BelongsTo<RefCourseType, $this>
     */
    public function courseType(): BelongsTo
    {
        return $this->belongsTo(RefCourseType::class, 'course_type_id');
    }

    /**
     * Get all evaluation components (parents and nested sub-methods) ordered by sort_order asc.
     *
     * @return HasMany<EvaluationTemplateComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(EvaluationTemplateComponent::class, 'evaluation_template_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get top-level evaluation components (parent_id is null) ordered by sort_order asc.
     *
     * @return HasMany<EvaluationTemplateComponent, $this>
     */
    public function topLevelComponents(): HasMany
    {
        return $this->hasMany(EvaluationTemplateComponent::class, 'evaluation_template_id')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Format a human-readable record title combining study program, curriculum year, and course type.
     */
    public function getDisplayTitleAttribute(): string
    {
        $program = $this->studyProgram?->formatted_name ?: '-';
        $courseType = $this->courseType?->name ?: '-';

        return sprintf('%s — %s (%s)', $program, $courseType, $this->curriculum_year);
    }
}
