<?php

namespace App\Models\Academic;

use App\Enums\StudentActivityStatus;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student Semester Activity (AKM / Aktivitas Kuliah Mahasiswa) storing IPS, IPK, and SKS per academic period.
 */
class StudentActivity extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_student_activities';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'academic_period_id',
        'status',
        'semester_credits',
        'total_credits',
        'semester_gpa',
        'cumulative_gpa',
        'tuition_fee',
        'feeder_financing_code',
        'feeder_id',
        'feeder_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StudentActivityStatus::class,
            'semester_credits' => 'integer',
            'total_credits' => 'integer',
            'semester_gpa' => 'decimal:2',
            'cumulative_gpa' => 'decimal:2',
            'tuition_fee' => 'decimal:2',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for AKM records.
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
     * Get the student associated with this semester activity.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the academic period for this semester activity.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }
}
