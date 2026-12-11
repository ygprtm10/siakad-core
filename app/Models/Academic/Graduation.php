<?php

namespace App\Models\Academic;

use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Judicium (Yudisium) and student exit record (graduation, drop-out, or withdrawal) with Neo Feeder tracking.
 */
class Graduation extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_graduations';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'academic_period_id',
        'exit_type',
        'status',
        'decree_number',
        'decree_date',
        'graduation_date',
        'national_diploma_number',
        'library_cleared',
        'finance_cleared',
        'final_gpa',
        'total_credits',
        'notes',
        'approved_by',
        'approved_at',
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
            'exit_type' => GraduationExitType::class,
            'status' => GraduationStatus::class,
            'decree_date' => 'date',
            'graduation_date' => 'date',
            'library_cleared' => 'boolean',
            'finance_cleared' => 'boolean',
            'final_gpa' => 'decimal:2',
            'total_credits' => 'integer',
            'approved_at' => 'datetime',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for Judicium / graduation records.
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
     * Get the student associated with this Judicium / graduation record.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the academic period in which graduation or exit occurred.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the administrator who approved or finalized this Judicium record.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
