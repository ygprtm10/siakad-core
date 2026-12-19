<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Prerequisite entry (Prasyarat Mata Kuliah) attached to a StudyProgramCurriculumCourse
 * with requirement type (Lulus / Sudah Ambil / Sedang Ambil) and optional minimum grade.
 */
class StudyProgramCurriculumCoursePrerequisite extends Model
{
    use LogsActivity;

    public const TYPE_PASSED = 'passed';

    public const TYPE_TAKEN = 'taken';

    public const TYPE_CONCURRENT = 'concurrent';

    /**
     * The table associated with the model.
     */
    protected $table = 'study_program_curriculum_course_prerequisites';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'requirement_type' => self::TYPE_PASSED,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_curriculum_course_id',
        'prerequisite_course_id',
        'requirement_type',
        'min_grade',
    ];

    /**
     * Configure activity logging options for prerequisite rows.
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
     * Get the parent StudyProgramCurriculumCourse record.
     *
     * @return BelongsTo<StudyProgramCurriculumCourse, $this>
     */
    public function curriculumCourse(): BelongsTo
    {
        return $this->belongsTo(
            StudyProgramCurriculumCourse::class,
            'study_program_curriculum_course_id',
        );
    }

    /**
     * Get the prerequisite academic Course record.
     *
     * @return BelongsTo<Course, $this>
     */
    public function prerequisiteCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'prerequisite_course_id')->withoutUnitScope();
    }

    /**
     * Localized Jenis Syarat select options.
     *
     * @return array<string, string>
     */
    public static function requirementTypeOptions(): array
    {
        return [
            self::TYPE_PASSED => __('academic.curriculum_management.study_program_curricula.prerequisite_types.passed'),
            self::TYPE_TAKEN => __('academic.curriculum_management.study_program_curricula.prerequisite_types.taken'),
            self::TYPE_CONCURRENT => __('academic.curriculum_management.study_program_curricula.prerequisite_types.concurrent'),
        ];
    }

    /**
     * Resolve localized label for a prerequisite requirement type code.
     */
    public static function resolveRequirementTypeLabel(?string $type): string
    {
        $options = self::requirementTypeOptions();
        $key = trim((string) ($type ?? ''));

        return $options[$key] ?? $options[self::TYPE_PASSED];
    }
}
