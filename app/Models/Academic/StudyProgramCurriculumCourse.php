<?php

namespace App\Models\Academic;

use App\Models\Reference\RefStudyConcentration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Course entry mapped into a Study Program Curriculum (Mata Kuliah Kurikulum)
 * with semester placement, minimum grade, mandatory/package flags, concentration, and prerequisites.
 */
class StudyProgramCurriculumCourse extends Model
{
    use LogsActivity;

    /**
     * Supported semester numbers (1..8) for curriculum placement.
     *
     * @var list<int>
     */
    public const SEMESTERS = [1, 2, 3, 4, 5, 6, 7, 8];

    /**
     * Supported minimum passing grade letters.
     *
     * @var list<string>
     */
    public const GRADE_OPTIONS = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'];

    /**
     * The table associated with the model.
     */
    protected $table = 'study_program_curriculum_courses';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'semester' => 1,
        'min_grade' => 'D',
        'is_mandatory' => true,
        'is_package' => false,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_curriculum_id',
        'course_id',
        'semester',
        'min_grade',
        'is_mandatory',
        'is_package',
        'topic',
        'basic_competency',
        'min_credits',
        'concentration_id',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'is_mandatory' => 'boolean',
            'is_package' => 'boolean',
            'min_credits' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for curriculum course rows.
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
     * Get the parent study program curriculum header.
     *
     * @return BelongsTo<StudyProgramCurriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(StudyProgramCurriculum::class, 'study_program_curriculum_id')
            ->withoutUnitScope();
    }

    /**
     * Get the mapped academic course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the legacy single study concentration (Konsentrasi Bidang Studi) for backward compatibility.
     *
     * @return BelongsTo<RefStudyConcentration, $this>
     */
    public function concentration(): BelongsTo
    {
        return $this->belongsTo(RefStudyConcentration::class, 'concentration_id');
    }

    /**
     * Get all assigned study concentrations (Konsentrasi Mata Kuliah) via the pivot table.
     *
     * @return BelongsToMany<RefStudyConcentration, $this>
     */
    public function concentrations(): BelongsToMany
    {
        return $this->belongsToMany(
            RefStudyConcentration::class,
            'study_program_curriculum_course_concentrations',
            'study_program_curriculum_course_id',
            'concentration_id',
        )
            ->orderBy('ref_study_concentrations.name')
            ->withTimestamps();
    }

    /**
     * Get structured prerequisite pivot rows (Prasyarat Mata Kuliah) with requirement_type and min_grade.
     *
     * @return HasMany<StudyProgramCurriculumCoursePrerequisite, $this>
     */
    public function prerequisiteItems(): HasMany
    {
        return $this->hasMany(
            StudyProgramCurriculumCoursePrerequisite::class,
            'study_program_curriculum_course_id',
        )->orderBy('id');
    }

    /**
     * Get prerequisite courses attached to this curriculum course row.
     *
     * @return BelongsToMany<Course, $this>
     */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(
            Course::class,
            'study_program_curriculum_course_prerequisites',
            'study_program_curriculum_course_id',
            'prerequisite_course_id',
        )
            ->withoutUnitScope()
            ->withPivot(['requirement_type', 'min_grade'])
            ->orderBy('academic_courses.code')
            ->withTimestamps();
    }

    /**
     * Resolve display label joining multi-concentration names with fallback to legacy concentration_id.
     */
    public function getConcentrationNamesDisplayAttribute(): string
    {
        $names = $this->concentrations
            ->pluck('name')
            ->filter(static fn (mixed $name): bool => filled($name))
            ->values()
            ->all();

        if ($names !== []) {
            return implode(', ', $names);
        }

        if ($this->concentration instanceof RefStudyConcentration && filled($this->concentration->name)) {
            return (string) $this->concentration->name;
        }

        return '-';
    }

    /**
     * Build key-value semester select options (1..8).
     *
     * @return array<int, string>
     */
    public static function semesterSelectOptions(): array
    {
        $options = [];

        foreach (self::SEMESTERS as $semester) {
            $options[$semester] = (string) $semester;
        }

        return $options;
    }

    /**
     * Build key-value minimum grade select options.
     *
     * @return array<string, string>
     */
    public static function gradeSelectOptions(): array
    {
        $options = [];

        foreach (self::GRADE_OPTIONS as $grade) {
            $options[$grade] = $grade;
        }

        return $options;
    }
}
