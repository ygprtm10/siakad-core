<?php

namespace App\Models\Academic;

use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefUniversityEducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * University/education-level Graduation Predicate (Predikat Kelulusan) rule scoped to
 * a Curriculum Year and University Education Level.
 */
class CurriculumLevelGraduationPredicate extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_level_graduation_predicates';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'no_retake_course' => false,
        'no_leave_or_inactive' => false,
        'is_new_student_only' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'curriculum_year',
        'education_level_id',
        'order_number',
        'code',
        'name_id',
        'name_en',
        'min_gpa',
        'max_gpa',
        'max_study_semesters',
        'no_retake_course',
        'no_leave_or_inactive',
        'is_new_student_only',
        'min_course_grade',
        'min_thesis_grade',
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
            'order_number' => 'integer',
            'min_gpa' => 'decimal:2',
            'max_gpa' => 'decimal:2',
            'max_study_semesters' => 'integer',
            'no_retake_course' => 'boolean',
            'no_leave_or_inactive' => 'boolean',
            'is_new_student_only' => 'boolean',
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
