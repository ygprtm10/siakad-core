<?php

namespace App\Models\StudentAffairs;

use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student Violation record (Daftar Pelanggaran / Pelanggaran Mahasiswa)
 * under SIM Akademik Kemahasiswaan > Pelanggaran.
 */
class StudentViolation extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_violations';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'points' => 0,
        'is_valid' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'ref_academic_period_id',
        'student_violation_type_id',
        'student_violation_group_id',
        'student_violation_sanction_id',
        'name',
        'location',
        'violation_date',
        'points',
        'supporting_file_path',
        'is_valid',
        'validated_by',
        'validated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'student_violation_type_id' => 'integer',
            'student_violation_group_id' => 'integer',
            'student_violation_sanction_id' => 'integer',
            'violation_date' => 'date',
            'points' => 'integer',
            'is_valid' => 'boolean',
            'validated_by' => 'integer',
            'validated_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('student_affairs')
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
     * @return BelongsTo<StudentViolationType, $this>
     */
    public function violationType(): BelongsTo
    {
        return $this->belongsTo(StudentViolationType::class, 'student_violation_type_id');
    }

    /**
     * @return BelongsTo<StudentViolationGroup, $this>
     */
    public function violationGroup(): BelongsTo
    {
        return $this->belongsTo(StudentViolationGroup::class, 'student_violation_group_id');
    }

    /**
     * @return BelongsTo<StudentViolationSanction, $this>
     */
    public function sanction(): BelongsTo
    {
        return $this->belongsTo(StudentViolationSanction::class, 'student_violation_sanction_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
