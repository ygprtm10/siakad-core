<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student exit record powering SIM Akademik Perkuliahan > Administrasi > Mahasiswa Keluar.
 */
class StudentExit extends Model
{
    use LogsActivity;

    public const STATUS_WITHDRAWN = 'withdrawn';

    public const STATUS_DROPOUT = 'dropout';

    public const STATUS_TRANSFER = 'transfer';

    public const STATUS_DECEASED = 'deceased';

    public const STATUS_MISSING = 'missing';

    public const STATUS_OTHER = 'other';

    protected $table = 'student_exits';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'previous_student_status' => 'active',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'last_academic_period_id',
        'exit_status',
        'sk_number',
        'sk_date',
        'exit_date',
        'notes',
        'attachment_path',
        'student_exit_batch_id',
        'previous_student_status',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'last_academic_period_id' => 'integer',
            'sk_date' => 'date',
            'exit_date' => 'date',
            'student_exit_batch_id' => 'integer',
            'created_by' => 'integer',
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
    public function lastAcademicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'last_academic_period_id');
    }

    /**
     * @return BelongsTo<StudentExitBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(StudentExitBatch::class, 'student_exit_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
