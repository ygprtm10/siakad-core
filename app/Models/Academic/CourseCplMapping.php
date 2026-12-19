<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mapping record linking an academic course to a master StudyProgramCpl outcome.
 */
class CourseCplMapping extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'course_cpl_mappings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'study_program_cpl_id',
    ];

    /**
     * Get the owning course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the mapped study program CPL record.
     *
     * @return BelongsTo<StudyProgramCpl, $this>
     */
    public function studyProgramCpl(): BelongsTo
    {
        return $this->belongsTo(StudyProgramCpl::class, 'study_program_cpl_id');
    }
}
