<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Transfer student grade conversion record powering
 * SIM Akademik Portal > Mahasiswa > Nilai Konversi and Kurikulum Mahasiswa.
 */
class StudentGradeConversion extends Model
{
    use LogsActivity;

    protected $table = 'student_grade_conversions';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'grade_point' => 0.00,
        'is_passed' => true,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'ref_academic_period_id',
        'origin_course_code',
        'origin_course_name',
        'origin_credits',
        'origin_grade',
        'course_id',
        'target_course_code',
        'target_course_name',
        'target_credits',
        'grade_letter',
        'grade_point',
        'is_passed',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'origin_credits' => 'integer',
            'course_id' => 'integer',
            'target_credits' => 'integer',
            'grade_point' => 'decimal:2',
            'is_passed' => 'boolean',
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
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }
}
