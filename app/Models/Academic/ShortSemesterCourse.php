<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Short Semester Course Offering (Buka Mata Kuliah dan Kelas / list-mkpendek)
 * under SIM Akademik Perkuliahan > Semester Pendek.
 */
class ShortSemesterCourse extends Model
{
    use LogsActivity;

    public const STATUS_WAITING = 'waiting';

    public const STATUS_QUOTA_MET = 'quota_met';

    public const STATUS_HELD = 'held';

    public const STATUS_CLASS_OPENED = 'class_opened';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_CLOSED = 'closed';

    protected $table = 'short_semester_courses';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_mandatory' => true,
        'min_applicants' => 0,
        'interested_count' => 0,
        'registered_count' => 0,
        'participant_count' => 0,
        'classes_count' => 0,
        'status' => self::STATUS_WAITING,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'short_semester_period_id',
        'curriculum_year',
        'course_id',
        'study_program_id',
        'is_mandatory',
        'min_applicants',
        'interested_count',
        'registered_count',
        'participant_count',
        'classes_count',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'short_semester_period_id' => 'integer',
            'course_id' => 'integer',
            'study_program_id' => 'integer',
            'is_mandatory' => 'boolean',
            'min_applicants' => 'integer',
            'interested_count' => 'integer',
            'registered_count' => 'integer',
            'participant_count' => 'integer',
            'classes_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<ShortSemesterPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(ShortSemesterPeriod::class, 'short_semester_period_id');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * @return HasMany<ShortSemesterRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(ShortSemesterRegistration::class, 'short_semester_course_id');
    }

    /**
     * Generated lecture classes linked to this short semester course offering.
     *
     * @return BelongsToMany<LectureClass, $this>
     */
    public function lectureClasses(): BelongsToMany
    {
        return $this->belongsToMany(
            LectureClass::class,
            'short_semester_course_classes',
            'short_semester_course_id',
            'lecture_class_id',
        )
            ->withoutUnitScope()
            ->withTimestamps();
    }
}
