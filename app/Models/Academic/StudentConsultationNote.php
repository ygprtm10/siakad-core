<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Academic advising consultation note attached to a student's per-semester
 * status record (Biodata Singkat & Catatan Konsultasi in Pembimbing Akademik).
 */
class StudentConsultationNote extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_consultation_notes';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_semester_status_id',
        'student_id',
        'advisor_employee_id',
        'consultation_date',
        'notes',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consultation_date' => 'date',
        ];
    }

    /**
     * Configure activity logging options for consultation notes.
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
     * Get the owning per-semester student status record.
     *
     * @return BelongsTo<StudentSemesterStatus, $this>
     */
    public function semesterStatus(): BelongsTo
    {
        return $this->belongsTo(StudentSemesterStatus::class, 'student_semester_status_id');
    }

    /**
     * Get the student associated with this consultation note.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the academic advisor employee who conducted the consultation.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function advisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'advisor_employee_id')->withoutUnitScope();
    }

    /**
     * Get the user who created this consultation note.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
