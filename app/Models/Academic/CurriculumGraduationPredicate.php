<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-curriculum graduation predicate rule (Predikat Kelulusan) belonging to
 * a StudyProgramCurriculum, defining GPA range, maximum study duration, and
 * optional additional academic eligibility criteria.
 */
class CurriculumGraduationPredicate extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_graduation_predicates';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_curriculum_id',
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
     * Normalize text attributes cleanly before persistence.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $predicate): void {
            $predicate->code = trim((string) $predicate->code);
            $predicate->name_id = trim((string) $predicate->name_id);

            $nameEn = trim((string) ($predicate->name_en ?? ''));
            $predicate->name_en = $nameEn !== '' ? $nameEn : null;

            $minCourseGrade = trim((string) ($predicate->min_course_grade ?? ''));
            $predicate->min_course_grade = $minCourseGrade !== '' ? $minCourseGrade : null;

            $minThesisGrade = trim((string) ($predicate->min_thesis_grade ?? ''));
            $predicate->min_thesis_grade = $minThesisGrade !== '' ? $minThesisGrade : null;
        });
    }

    /**
     * Configure activity logging options for curriculum graduation predicates.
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
}
