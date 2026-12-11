<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-period study program configuration defining the default curriculum for newly enrolled students.
 */
class StudyProgramSetting extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_study_program_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_id',
        'academic_period_id',
        'default_new_student_curriculum_id',
    ];

    /**
     * Configure activity logging options for study program settings.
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
     * Get the study program associated with this setting.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the academic period associated with this setting.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the default curriculum assigned to new students in this study program and period.
     *
     * @return BelongsTo<Curriculum, $this>
     */
    public function defaultNewStudentCurriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'default_new_student_curriculum_id')->withoutUnitScope();
    }
}
