<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Inbound Kampus Berdampak (Merdeka) student record managed under
 * SIM Akademik Kampus Berdampak > Mahasiswa (list-mahasiswakm).
 */
class KmStudent extends Model
{
    use HasUnitScope;
    use LogsActivity;

    public const ORIGIN_DOMESTIC = 'domestic';

    public const ORIGIN_INTERNATIONAL = 'international';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_WITHDRAWN = 'withdrawn';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * The table associated with the model.
     */
    protected $table = 'km_students';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'gender' => 'L',
        'origin_type' => self::ORIGIN_DOMESTIC,
        'nationality_code' => 'IDN',
        'is_email_verified' => false,
        'status' => self::STATUS_ACTIVE,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nim',
        'name',
        'gender',
        'birth_place',
        'birth_date',
        'religion_code',
        'mother_name',
        'entry_academic_period_id',
        'target_study_program_id',
        'planned_graduation_period_id',
        'origin_university_code',
        'origin_university_name',
        'origin_study_program_code',
        'origin_study_program_name',
        'origin_type',
        'nationality_code',
        'nik',
        'passport_number',
        'nisn',
        'province_code',
        'province_name',
        'city_code',
        'city_name',
        'district_code',
        'district_name',
        'village',
        'hamlet',
        'address',
        'phone',
        'email',
        'is_email_verified',
        'status',
        'completion_period_id',
        'completion_date',
        'completion_sk_number',
        'completion_sk_date',
        'completion_notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'entry_academic_period_id' => 'integer',
            'target_study_program_id' => 'integer',
            'planned_graduation_period_id' => 'integer',
            'is_email_verified' => 'boolean',
            'completion_period_id' => 'integer',
            'completion_date' => 'date',
            'completion_sk_date' => 'date',
        ];
    }

    /**
     * Return the unit scope column for study-program isolation.
     */
    public function getUnitScopeColumn(): string
    {
        return 'target_study_program_id';
    }

    /**
     * Configure activity logging options for Kampus Berdampak students.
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
     * Get the entry academic period.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function entryAcademicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'entry_academic_period_id');
    }

    /**
     * Get the target host study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function targetStudyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'target_study_program_id')->withoutUnitScope();
    }

    /**
     * Get the planned graduation/completion academic period.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function plannedGraduationPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'planned_graduation_period_id');
    }

    /**
     * Get the actual completion academic period.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function completionPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'completion_period_id');
    }

    /**
     * Get all class enrollments for this student.
     *
     * @return HasMany<KmClassEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(KmClassEnrollment::class, 'km_student_id')->orderBy('id');
    }

    /**
     * Get all semester history snapshots for this student.
     *
     * @return HasMany<KmStudentSemesterHistory, $this>
     */
    public function semesterHistories(): HasMany
    {
        return $this->hasMany(KmStudentSemesterHistory::class, 'km_student_id')->orderByDesc('ref_academic_period_id');
    }

    /**
     * Resolve localized student status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((string) $this->status) {
            self::STATUS_COMPLETED => __('kampus_berdampak.student_statuses.completed'),
            self::STATUS_WITHDRAWN => __('kampus_berdampak.student_statuses.withdrawn'),
            self::STATUS_INACTIVE => __('kampus_berdampak.student_statuses.inactive'),
            default => __('kampus_berdampak.student_statuses.active'),
        };
    }

    /**
     * Resolve semantic Filament badge color for student status.
     */
    public function getStatusColorAttribute(): string
    {
        return match ((string) $this->status) {
            self::STATUS_COMPLETED => 'info',
            self::STATUS_WITHDRAWN => 'danger',
            self::STATUS_INACTIVE => 'gray',
            default => 'success',
        };
    }

    /**
     * Resolve localized origin type label.
     */
    public function getOriginTypeLabelAttribute(): string
    {
        return match ((string) $this->origin_type) {
            self::ORIGIN_INTERNATIONAL => __('kampus_berdampak.origin_types.international'),
            default => __('kampus_berdampak.origin_types.domestic'),
        };
    }

    /**
     * Resolve formatted NIM + Name display string.
     */
    public function getDisplayLabelAttribute(): string
    {
        return sprintf('%s - %s', (string) $this->nim, (string) $this->name);
    }
}
