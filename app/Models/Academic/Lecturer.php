<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\RefFunctionalPosition;
use App\Models\Reference\RefRankGrade;
use App\Models\Reference\RefStructuralPosition;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Academic lecturer and employee master record (backed by academic_lecturers)
 * supporting NIP/NIDN/NUPTK/NIDK/NUPN/NBM, hierarchical homebase, contacts,
 * staffing references, advising quotas, teaching assignments, and Neo Feeder sync.
 */
class Lecturer extends Model
{
    use HasUnitScope;
    use LogsActivity;

    public const HOMEBASE_TYPE_UNIVERSITY = 'university';

    public const HOMEBASE_TYPE_FACULTY = 'faculty';

    public const HOMEBASE_TYPE_STUDY_PROGRAM = 'study_program';

    /**
     * Supported hierarchical homebase unit types.
     *
     * @var list<string>
     */
    public const HOMEBASE_TYPES = [
        self::HOMEBASE_TYPE_UNIVERSITY,
        self::HOMEBASE_TYPE_FACULTY,
        self::HOMEBASE_TYPE_STUDY_PROGRAM,
    ];

    public const GENDER_MALE = 'L';

    public const GENDER_FEMALE = 'P';

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_lecturers';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'homebase_type' => self::HOMEBASE_TYPE_STUDY_PROGRAM,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'homebase_program_id',
        'homebase_type',
        'homebase_id',
        'nip',
        'nidn',
        'nuptk',
        'nidk',
        'nupn',
        'nbm',
        'full_name',
        'front_title',
        'back_title',
        'gender',
        'birth_place',
        'birth_date',
        'religion_id',
        'photo_path',
        'national_id_number',
        'email',
        'phone',
        'mobile_phone',
        'mobile_phone_ownership',
        'campus_email',
        'personal_email',
        'home_address',
        'employee_status_id',
        'employee_type_id',
        'functional_position_id',
        'rank_id',
        'structural_position_id',
        'academic_advisor_quota',
        'thesis_advisor_quota',
        'last_education_id',
        'alma_mater_university',
        'alma_mater_study_program',
        'field_of_study',
        'signature_path',
        'signature_original_filename',
        'is_active',
        'feeder_id',
        'feeder_assignment_id',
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
            'homebase_id' => 'integer',
            'birth_date' => 'date',
            'academic_advisor_quota' => 'integer',
            'thesis_advisor_quota' => 'integer',
            'is_active' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Keep SEVIMA employee columns and legacy Neo Feeder lecturer columns synchronized automatically on save.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $model): void {
            // Homebase synchronization between (homebase_type, homebase_id) and legacy homebase_program_id
            if ($model->isDirty('homebase_type') || $model->isDirty('homebase_id')) {
                if ($model->homebase_type === self::HOMEBASE_TYPE_STUDY_PROGRAM && $model->homebase_id !== null) {
                    $model->homebase_program_id = (int) $model->homebase_id;
                } else {
                    $model->homebase_program_id = null;
                }
            } elseif ($model->homebase_program_id !== null && $model->homebase_id === null) {
                $model->homebase_type = self::HOMEBASE_TYPE_STUDY_PROGRAM;
                $model->homebase_id = (int) $model->homebase_program_id;
            } elseif ($model->homebase_type === self::HOMEBASE_TYPE_STUDY_PROGRAM && $model->homebase_id !== null && $model->homebase_program_id === null) {
                $model->homebase_program_id = (int) $model->homebase_id;
            }

            // Email bidirectional sync between campus_email/personal_email and legacy email column
            if ($model->isDirty('campus_email') || $model->isDirty('personal_email')) {
                $model->email = filled($model->campus_email)
                    ? $model->campus_email
                    : (filled($model->personal_email) ? $model->personal_email : null);
            } elseif (filled($model->email) && blank($model->campus_email) && blank($model->personal_email)) {
                $model->campus_email = $model->email;
            } elseif (blank($model->email)) {
                $model->email = $model->campus_email ?: $model->personal_email;
            }

            // Fallback NIP from NIDN when created via legacy Lecturer flows without explicit NIP
            if (blank($model->nip) && filled($model->nidn)) {
                $model->nip = trim((string) $model->nidn);
            }

            // Synchronize employee_status_id and legacy is_active boolean flag
            if ($model->employee_status_id !== null && ($model->isDirty('employee_status_id') || ! $model->exists)) {
                $status = RefEmployeeActiveStatus::query()->find($model->employee_status_id);

                if ($status instanceof RefEmployeeActiveStatus) {
                    $model->is_active = ! (bool) $status->is_exit_status;
                }
            } elseif ($model->employee_status_id === null) {
                $targetCode = $model->is_active === false ? 'TA' : 'AA';
                $statusId = RefEmployeeActiveStatus::query()->where('code', $targetCode)->value('id');

                if ($statusId !== null) {
                    $model->employee_status_id = (int) $statusId;
                }
            }
        });
    }

    /**
     * Return the column used for study program unit scope filtering.
     */
    public function getUnitScopeColumn(): string
    {
        return 'homebase_program_id';
    }

    /**
     * Configure activity logging options for lecturers/employees.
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
     * Build the formatted full name including front and back academic titles.
     */
    public function getFullNameWithTitlesAttribute(): string
    {
        $parts = array_filter([
            filled($this->front_title) ? trim((string) $this->front_title) : null,
            trim((string) $this->full_name),
        ]);

        $name = implode(' ', $parts);

        if (filled($this->back_title)) {
            $name .= ', '.trim((string) $this->back_title);
        }

        return $name;
    }

    /**
     * Legacy display name alias returning the full name with academic titles.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->full_name_with_titles;
    }

    /**
     * Extract crisp uppercase 2-letter monogram initials from the employee name (e.g. "FR" for "Fuad Ramdhan").
     */
    public function getInitialsAttribute(): string
    {
        $clean = trim(preg_replace('/[^A-Za-z0-9\s]/', ' ', (string) $this->full_name) ?? '');

        if ($clean === '') {
            return 'PG';
        }

        $words = array_values(array_filter(
            preg_split('/\s+/', $clean) ?: [],
            static fn (string $word): bool => $word !== '',
        ));

        if (count($words) === 1) {
            return strtoupper(mb_substr($words[0], 0, 2));
        }

        $first = mb_substr($words[0], 0, 1);
        $second = mb_substr($words[1], 0, 1);

        return strtoupper($first.$second);
    }

    /**
     * Resolve the human-readable Home Base label dynamically across University, Faculty, or Study Program.
     */
    public function getHomebaseLabelAttribute(): string
    {
        if ($this->homebase_type === self::HOMEBASE_TYPE_UNIVERSITY && $this->homebase_id !== null) {
            $university = UniversityProfile::query()->find($this->homebase_id);

            return $university instanceof UniversityProfile
                ? (string) $university->name
                : '-';
        }

        if ($this->homebase_type === self::HOMEBASE_TYPE_FACULTY && $this->homebase_id !== null) {
            $faculty = Faculty::query()->find($this->homebase_id);

            return $faculty instanceof Faculty
                ? (string) $faculty->name
                : '-';
        }

        if ($this->relationLoaded('homebaseProgram') && $this->homebaseProgram instanceof StudyProgram) {
            return $this->homebaseProgram->formatted_name;
        }

        $programId = $this->homebase_program_id ?? ($this->homebase_type === self::HOMEBASE_TYPE_STUDY_PROGRAM ? $this->homebase_id : null);

        if ($programId !== null) {
            $program = StudyProgram::query()->withoutUnitScope()->find($programId);

            return $program instanceof StudyProgram
                ? $program->formatted_name
                : '-';
        }

        return '-';
    }

    /**
     * Build the composite Home Base select key ("{homebase_type}:{homebase_id}").
     */
    public function getHomebaseKeyAttribute(): ?string
    {
        if (filled($this->homebase_type) && $this->homebase_id !== null) {
            return sprintf('%s:%d', $this->homebase_type, (int) $this->homebase_id);
        }

        if ($this->homebase_program_id !== null) {
            return sprintf('%s:%d', self::HOMEBASE_TYPE_STUDY_PROGRAM, (int) $this->homebase_program_id);
        }

        return null;
    }

    /**
     * Return the primary phone number (phone first, falling back to mobile_phone).
     */
    public function getPrimaryPhoneAttribute(): ?string
    {
        if (filled($this->phone)) {
            return (string) $this->phone;
        }

        return filled($this->mobile_phone) ? (string) $this->mobile_phone : null;
    }

    /**
     * Return the primary email address (campus_email first, falling back to personal_email or email).
     */
    public function getPrimaryEmailAttribute(): ?string
    {
        if (filled($this->campus_email)) {
            return (string) $this->campus_email;
        }

        if (filled($this->personal_email)) {
            return (string) $this->personal_email;
        }

        return filled($this->email) ? (string) $this->email : null;
    }

    /**
     * Return the localized gender label for L / P values.
     */
    public function getGenderLabelAttribute(): ?string
    {
        if (blank($this->gender)) {
            return null;
        }

        $options = self::genderOptions();

        return $options[(string) $this->gender] ?? (string) $this->gender;
    }

    /**
     * Localized gender options keyed by SEVIMA code ('L' / 'P').
     *
     * @return array<string, string>
     */
    public static function genderOptions(): array
    {
        return [
            self::GENDER_MALE => __('academic.employees.gender_options.L'),
            self::GENDER_FEMALE => __('academic.employees.gender_options.P'),
        ];
    }

    /**
     * Localized mobile phone ownership options.
     *
     * @return array<string, string>
     */
    public static function mobilePhoneOwnershipOptions(): array
    {
        return [
            'Pribadi' => __('academic.employees.phone_ownership_options.personal'),
            'Kantor' => __('academic.employees.phone_ownership_options.office'),
            'Keluarga' => __('academic.employees.phone_ownership_options.family'),
        ];
    }

    /**
     * Get the authentication user account linked to this employee.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the employee's homebase study program (when homebase_type is study_program).
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function homebaseProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'homebase_program_id')->withoutUnitScope();
    }

    /**
     * Get the employee's religion reference.
     *
     * @return BelongsTo<Religion, $this>
     */
    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class, 'religion_id');
    }

    /**
     * Get the employee's active status reference (Status Keaktifan).
     *
     * @return BelongsTo<RefEmployeeActiveStatus, $this>
     */
    public function employeeStatus(): BelongsTo
    {
        return $this->belongsTo(RefEmployeeActiveStatus::class, 'employee_status_id');
    }

    /**
     * Get the employee type reference (Jenis Pegawai).
     *
     * @return BelongsTo<RefEmployeeType, $this>
     */
    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(RefEmployeeType::class, 'employee_type_id');
    }

    /**
     * Get the employee functional position reference (Jabatan Fungsional).
     *
     * @return BelongsTo<RefFunctionalPosition, $this>
     */
    public function functionalPosition(): BelongsTo
    {
        return $this->belongsTo(RefFunctionalPosition::class, 'functional_position_id');
    }

    /**
     * Get the employee civil rank grade reference (Golongan/Pangkat).
     *
     * @return BelongsTo<RefRankGrade, $this>
     */
    public function rankGrade(): BelongsTo
    {
        return $this->belongsTo(RefRankGrade::class, 'rank_id');
    }

    /**
     * Get the employee structural position reference (Jabatan Struktural).
     *
     * @return BelongsTo<RefStructuralPosition, $this>
     */
    public function structuralPosition(): BelongsTo
    {
        return $this->belongsTo(RefStructuralPosition::class, 'structural_position_id');
    }

    /**
     * Get the employee's last education level reference (Pendidikan Terakhir).
     *
     * @return BelongsTo<RefEducationLevel, $this>
     */
    public function lastEducation(): BelongsTo
    {
        return $this->belongsTo(RefEducationLevel::class, 'last_education_id');
    }

    /**
     * Get students advised by this lecturer as Academic Advisor (PA).
     *
     * @return HasMany<Student, $this>
     */
    public function advisedStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'advisor_lecturer_id')->withoutUnitScope();
    }

    /**
     * Get class teaching assignment pivot records for this lecturer.
     *
     * @return HasMany<ClassLecturer, $this>
     */
    public function classAssignments(): HasMany
    {
        return $this->hasMany(ClassLecturer::class, 'lecturer_id');
    }

    public function teachingInPeriod(int $periodId): BelongsToMany
    {
        return $this->courseClasses()
            ->where('academic_period_id', $periodId)
            ->where('is_active', true);
    }

    /**
     * Get course classes assigned to this lecturer.
     *
     * @return BelongsToMany<CourseClass, $this>
     */
    public function courseClasses(): BelongsToMany
    {
        return $this->belongsToMany(
            CourseClass::class,
            'academic_class_lecturers',
            'lecturer_id',
            'course_class_id',
        )
            ->withoutUnitScope()
            ->withPivot(['is_primary', 'credit_allocation', 'planned_meetings', 'actual_meetings', 'feeder_id', 'feeder_synced_at'])
            ->withTimestamps();
    }

    /**
     * Get thesis supervision logs recorded by this lecturer.
     *
     * @return HasMany<FinalProjectLog, $this>
     */
    public function finalProjectLogs(): HasMany
    {
        return $this->hasMany(FinalProjectLog::class, 'lecturer_id');
    }

    /**
     * Normalize a relative public-disk storage path without duplicating any leading storage/ prefix.
     */
    public static function normalizePublicStoragePath(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', trim((string) $path)), '/');

        while (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        }

        if (str_starts_with($normalized, 'public/')) {
            $normalized = substr($normalized, strlen('public/'));
        }

        return $normalized !== '' ? $normalized : null;
    }

    /**
     * Get the safe request-host-aware public URL for the uploaded employee photo if the file exists.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        $normalized = self::normalizePublicStoragePath($this->photo_path);

        if ($normalized === null || ! Storage::disk('public')->exists($normalized)) {
            return null;
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Get the public disk URL for the uploaded signature image if present on disk.
     */
    public function getSignatureUrlAttribute(): ?string
    {
        $normalized = self::normalizePublicStoragePath($this->signature_path);

        if ($normalized === null || ! Storage::disk('public')->exists($normalized)) {
            return null;
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Get the display filename for the uploaded signature file.
     */
    public function getSignatureDisplayNameAttribute(): ?string
    {
        if (blank($this->signature_path)) {
            return null;
        }

        if (filled($this->signature_original_filename)) {
            return (string) $this->signature_original_filename;
        }

        return basename((string) $this->signature_path);
    }

    /**
     * Get academic periods where this employee is assigned as exam chairperson.
     *
     * @return HasMany<AcademicPeriod, $this>
     */
    public function chairedAcademicPeriods(): HasMany
    {
        return $this->hasMany(AcademicPeriod::class, 'exam_chairperson_id');
    }

    /**
     * Get teaching schedules assigned to this employee (Jadwal Mengajar).
     *
     * @return HasMany<TeachingSchedule, $this>
     */
    public function teachingSchedules(): HasMany
    {
        return $this->hasMany(TeachingSchedule::class, 'employee_id');
    }

    /**
     * Get scheduled or completed lecture sessions for this employee (Jadwal Perkuliahan / Minggu Ini).
     *
     * @return HasMany<LectureSession, $this>
     */
    public function lectureSessions(): HasMany
    {
        return $this->hasMany(LectureSession::class, 'employee_id');
    }

    /**
     * Get thesis examination assignments for this employee (Ujian Tugas Akhir).
     *
     * @return HasMany<ThesisExam, $this>
     */
    public function thesisExams(): HasMany
    {
        return $this->hasMany(ThesisExam::class, 'employee_id');
    }
}
