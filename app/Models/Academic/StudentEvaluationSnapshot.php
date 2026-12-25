<?php

namespace App\Models\Academic;

use App\Enums\StudentEvaluationStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Persisted student evaluation and graduation prediction snapshot
 * computed on demand by Perkuliahan > Administrasi > Evaluasi Mahasiswa.
 */
class StudentEvaluationSnapshot extends Model
{
    use LogsActivity;

    protected $table = 'student_evaluation_snapshots';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'study_duration_semesters' => 1,
        'semester_number' => 1,
        'passed_credits' => 0,
        'ipk' => 0.00,
        'ips' => 0.00,
        'attendance_pct' => 0.00,
        'progress_score' => 0.00,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'student_id',
        'study_program_id',
        'entry_period_label',
        'study_duration_semesters',
        'semester_number',
        'passed_credits',
        'ipk',
        'ips',
        'attendance_pct',
        'progress_score',
        'evaluation_status',
        'risk_notes',
        'computed_by',
        'computed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'student_id' => 'integer',
            'study_program_id' => 'integer',
            'study_duration_semesters' => 'integer',
            'semester_number' => 'integer',
            'passed_credits' => 'integer',
            'ipk' => 'decimal:2',
            'ips' => 'decimal:2',
            'attendance_pct' => 'decimal:2',
            'progress_score' => 'decimal:2',
            'evaluation_status' => StudentEvaluationStatus::class,
            'computed_by' => 'integer',
            'computed_at' => 'datetime',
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
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function computedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'computed_by');
    }
}
