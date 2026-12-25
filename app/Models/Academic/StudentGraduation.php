<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * 1-to-1 student graduation ceremony participant record (Wisuda) on academic_students,
 * future-ready for Perkuliahan > Data Wisuda.
 */
class StudentGraduation extends Model
{
    use LogsActivity;

    public const ATTENDANCE_CONFIRMED = 'confirmed';

    public const ATTENDANCE_PENDING = 'pending';

    public const ATTENDANCE_ABSENT = 'absent';

    public const VALIDATION_VALID = 'valid';

    public const VALIDATION_PENDING = 'pending';

    /**
     * The table associated with the model.
     */
    protected $table = 'student_graduations';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'invitation_count' => 2,
        'attendance_status' => self::ATTENDANCE_CONFIRMED,
        'validation_status' => self::VALIDATION_VALID,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'graduation_period_name',
        'session_group',
        'graduation_date',
        'venue',
        'seat_number',
        'registered_at',
        'yudisium_period_name',
        'yudisium_sk_number',
        'graduated_at',
        'graduation_predicate',
        'gown_size',
        'invitation_count',
        'attendance_status',
        'validation_status',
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
            'student_id' => 'integer',
            'graduation_date' => 'date',
            'registered_at' => 'date',
            'graduated_at' => 'date',
            'invitation_count' => 'integer',
        ];
    }

    /**
     * Configure activity logging options.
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
     * Get the owning student record.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }
}
