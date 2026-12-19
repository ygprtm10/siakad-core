<?php

namespace App\Models\Academic;

use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefRequiredElectiveGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Mapping between a Curriculum Year, a Mandatory Elective Course Group (Grup MK Wajib Pilihan),
 * and a catalog Course (SEVIMA set_grupmk).
 */
class CurriculumMandatoryElectiveGroup extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'curriculum_mandatory_elective_groups';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'curriculum_year',
        'course_group_id',
        'course_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course_group_id' => 'integer',
            'course_id' => 'integer',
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
     * Get the mandatory elective course group (Grup Mata Kuliah / ref_required_elective_groups).
     *
     * @return BelongsTo<RefRequiredElectiveGroup, $this>
     */
    public function courseGroup(): BelongsTo
    {
        return $this->belongsTo(RefRequiredElectiveGroup::class, 'course_group_id');
    }

    /**
     * Get the assigned catalog course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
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

    /**
     * Format the associated course as "{code} - {name}".
     */
    public function getCourseDisplayLabelAttribute(): string
    {
        $course = $this->course;

        if (! $course instanceof Course) {
            return '-';
        }

        return sprintf('%s - %s', trim((string) $course->code), trim((string) $course->name));
    }
}
