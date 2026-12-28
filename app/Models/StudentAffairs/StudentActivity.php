<?php

namespace App\Models\StudentAffairs;

use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student Activity and Achievement record (Aktivitas dan Prestasi Mahasiswa)
 * under SIM Akademik Kemahasiswaan > Aktivitas.
 */
class StudentActivity extends Model
{
    use LogsActivity;

    public const VALIDATION_PENDING = 0;

    public const VALIDATION_VALID = 1;

    public const VALIDATION_INVALID = 2;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_activities';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_academic' => true,
        'points' => 0,
        'validation_status' => self::VALIDATION_PENDING,
        'show_in_skpi' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'student_activity_group_id',
        'activity_type_code',
        'ref_academic_period_id',
        'name',
        'name_en',
        'student_activity_level_id',
        'student_activity_rank_id',
        'is_academic',
        'role_title',
        'location',
        'organizer',
        'start_date',
        'end_date',
        'student_activity_document_type_id',
        'sk_number',
        'sk_date',
        'document_file_path',
        'submitted_at',
        'points',
        'validation_status',
        'show_in_skpi',
        'validator_user_id',
        'validator_name',
        'validated_at',
        'notes',
        'document_link',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'student_activity_group_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'student_activity_level_id' => 'integer',
            'student_activity_rank_id' => 'integer',
            'is_academic' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'student_activity_document_type_id' => 'integer',
            'sk_date' => 'date',
            'submitted_at' => 'date',
            'points' => 'integer',
            'validation_status' => 'integer',
            'show_in_skpi' => 'boolean',
            'validator_user_id' => 'integer',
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
     * @return BelongsTo<StudentActivityGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(StudentActivityGroup::class, 'student_activity_group_id');
    }

    /**
     * @return BelongsTo<StudentActivityType, $this>
     */
    public function activityType(): BelongsTo
    {
        return $this->belongsTo(StudentActivityType::class, 'activity_type_code', 'code');
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return BelongsTo<StudentActivityLevel, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(StudentActivityLevel::class, 'student_activity_level_id');
    }

    /**
     * @return BelongsTo<StudentActivityRank, $this>
     */
    public function rank(): BelongsTo
    {
        return $this->belongsTo(StudentActivityRank::class, 'student_activity_rank_id');
    }

    /**
     * @return BelongsTo<StudentActivityDocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(StudentActivityDocumentType::class, 'student_activity_document_type_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_user_id');
    }

    /**
     * @return HasMany<StudentActivitySupervisor, $this>
     */
    public function supervisors(): HasMany
    {
        return $this->hasMany(StudentActivitySupervisor::class, 'student_activity_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
