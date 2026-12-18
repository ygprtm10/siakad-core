<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-study-program lecture date overrides for an academic period.
 */
class RefAcademicPeriodStudyProgram extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_academic_period_study_programs';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'study_program_id',
        'lecture_start_date',
        'lecture_end_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_start_date' => 'date',
            'lecture_end_date' => 'date',
        ];
    }

    /**
     * Configure activity logging options for study program period date overrides.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the academic period owning this study program date override.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the study program associated with this date override.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }
}
