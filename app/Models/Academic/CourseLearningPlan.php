<?php

namespace App\Models\Academic;

use App\Models\Reference\RefMeetingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-session course learning plan (Rencana Pembelajaran) record linked to a course,
 * a reference meeting type (ref_meeting_types), and mapped CPMKs.
 */
class CourseLearningPlan extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'course_learning_plans';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'session_number',
        'meeting_type_id',
        'material_id',
        'material_en',
        'assessment_indicator',
        'assessment_criteria',
        'offline_method',
        'online_method',
        'assessment_weight',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'assessment_weight' => 'decimal:2',
        ];
    }

    /**
     * Configure activity logging options for course learning plans.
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
     * Get the owning course.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Get the reference meeting type (Jenis Pertemuan).
     *
     * @return BelongsTo<RefMeetingType, $this>
     */
    public function meetingType(): BelongsTo
    {
        return $this->belongsTo(RefMeetingType::class, 'meeting_type_id');
    }

    /**
     * Get mapped Course Learning Outcomes (CPMK) ordered by sort_order.
     *
     * @return BelongsToMany<CourseCpmk, $this>
     */
    public function cpmks(): BelongsToMany
    {
        return $this->belongsToMany(
            CourseCpmk::class,
            'course_learning_plan_cpmks',
            'course_learning_plan_id',
            'course_cpmk_id',
        )
            ->orderBy('course_cpmks.sort_order')
            ->orderBy('course_cpmks.id')
            ->withTimestamps();
    }

    /**
     * Return formatted assessment weight string (e.g. "15.00") or null when blank.
     */
    public function getFormattedWeightAttribute(): ?string
    {
        if ($this->assessment_weight === null) {
            return null;
        }

        return number_format((float) $this->assessment_weight, 2, '.', '');
    }

    /**
     * Build a concise combined HTML summary of offline (Luring) and online (Daring) teaching methods.
     */
    public function getCombinedMethodsHtmlAttribute(): ?string
    {
        $parts = [];

        if (filled($this->offline_method)) {
            $parts[] = '<div><strong>'.e(__('academic.curriculum_management.courses.learning_plans.labels.offline_short')).':</strong> '.$this->offline_method.'</div>';
        }

        if (filled($this->online_method)) {
            $parts[] = '<div><strong>'.e(__('academic.curriculum_management.courses.learning_plans.labels.online_short')).':</strong> '.$this->online_method.'</div>';
        }

        return $parts !== [] ? implode('', $parts) : null;
    }
}
