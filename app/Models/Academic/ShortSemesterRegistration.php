<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student registration/participation row for a Short Semester Course offering.
 */
class ShortSemesterRegistration extends Model
{
    use LogsActivity;

    public const STATUS_INTERESTED = 'interested';

    public const STATUS_REGISTERED = 'registered';

    public const STATUS_PARTICIPANT = 'participant';

    protected $table = 'short_semester_registrations';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_REGISTERED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'short_semester_course_id',
        'student_id',
        'lecture_class_id',
        'status',
        'registered_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'short_semester_course_id' => 'integer',
            'student_id' => 'integer',
            'lecture_class_id' => 'integer',
            'registered_by' => 'integer',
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
     * @return BelongsTo<ShortSemesterCourse, $this>
     */
    public function shortSemesterCourse(): BelongsTo
    {
        return $this->belongsTo(ShortSemesterCourse::class, 'short_semester_course_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
