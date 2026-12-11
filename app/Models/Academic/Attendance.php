<?php

namespace App\Models\Academic;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Individual student attendance record for a specific class meeting.
 */
class Attendance extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'academic_attendances';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'class_meeting_id',
        'student_id',
        'status',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
        ];
    }

    /**
     * Get the parent class meeting.
     *
     * @return BelongsTo<ClassMeeting, $this>
     */
    public function classMeeting(): BelongsTo
    {
        return $this->belongsTo(ClassMeeting::class, 'class_meeting_id');
    }

    /**
     * Get the student whose attendance was recorded.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }
}
