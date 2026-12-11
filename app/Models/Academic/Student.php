<?php

namespace App\Models\Academic;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Admission\Applicant;
use App\Models\Concerns\HasUnitScope;
use App\Models\Finance\Invoice;
use App\Models\Finance\StudentScholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Academic student master record with full Neo Feeder PDDikti biodata compatibility.
 */
class Student extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_students';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'study_program_id',
        'curriculum_id',
        'entry_period_id',
        'advisor_lecturer_id',
        'nim',
        'full_name',
        'national_id_number',
        'national_student_id',
        'gender',
        'birth_place',
        'birth_date',
        'religion_id',
        'mother_name',
        'phone',
        'email',
        'province_region_id',
        'regency_region_id',
        'district_region_id',
        'feeder_region_id',
        'village',
        'rt',
        'rw',
        'street_address',
        'postal_code',
        'registration_type_id',
        'feeder_financing_code',
        'status',
        'feeder_id',
        'feeder_registration_id',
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
            'gender' => Gender::class,
            'birth_date' => 'date',
            'status' => StudentStatus::class,
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for student records.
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
     * Get the authentication user account associated with this student.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the study program in which this student is enrolled.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * Get the curriculum assigned to this student.
     *
     * @return BelongsTo<Curriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id')->withoutUnitScope();
    }

    /**
     * Get the entry academic period for this student.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function entryPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'entry_period_id');
    }

    /**
     * Get the assigned Academic Advisor (Dosen PA) for this student.
     *
     * @return BelongsTo<Lecturer, $this>
     */
    public function advisorLecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'advisor_lecturer_id')->withoutUnitScope();
    }

    /**
     * Get the student's religion reference.
     *
     * @return BelongsTo<Religion, $this>
     */
    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class, 'religion_id');
    }

    /**
     * Get the student's Neo Feeder registration type reference.
     *
     * @return BelongsTo<RegistrationType, $this>
     */
    public function registrationType(): BelongsTo
    {
        return $this->belongsTo(RegistrationType::class, 'registration_type_id');
    }

    /**
     * Get the province region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function provinceRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'province_region_id');
    }

    /**
     * Get the regency/city region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function regencyRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regency_region_id');
    }

    /**
     * Get the district region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function districtRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'district_region_id');
    }

    /**
     * Get the originating admission applicant record, if enrolled from Admission.
     *
     * @return HasOne<Applicant, $this>
     */
    public function applicant(): HasOne
    {
        return $this->hasOne(Applicant::class, 'student_id');
    }

    /**
     * Get all finance invoices linked to this student.
     *
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'student_id');
    }

    /**
     * Get scholarship assignments linked to this student.
     *
     * @return HasMany<StudentScholarship, $this>
     */
    public function studentScholarships(): HasMany
    {
        return $this->hasMany(StudentScholarship::class, 'student_id');
    }

    /**
     * Get all study plans (KRS) belonging to this student.
     *
     * @return HasMany<StudyPlan, $this>
     */
    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class, 'student_id');
    }

    /**
     * Get all semester activity (AKM) records for this student.
     *
     * @return HasMany<StudentActivity, $this>
     */
    public function studentActivities(): HasMany
    {
        return $this->hasMany(StudentActivity::class, 'student_id');
    }

    /**
     * Get all attendance records for this student.
     *
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    /**
     * Get all EDOM evaluation responses submitted by this student.
     *
     * @return HasMany<EvaluationResponse, $this>
     */
    public function evaluationResponses(): HasMany
    {
        return $this->hasMany(EvaluationResponse::class, 'student_id');
    }

    /**
     * Get all thesis / final project records belonging to this student.
     *
     * @return HasMany<FinalProject, $this>
     */
    public function finalProjects(): HasMany
    {
        return $this->hasMany(FinalProject::class, 'student_id')->orderByDesc('id');
    }

    /**
     * Get the latest thesis / final project record for this student.
     *
     * @return HasOne<FinalProject, $this>
     */
    public function latestFinalProject(): HasOne
    {
        return $this->hasOne(FinalProject::class, 'student_id')->latestOfMany();
    }

    /**
     * Get the Judicium / graduation exit record for this student.
     *
     * @return HasOne<Graduation, $this>
     */
    public function graduation(): HasOne
    {
        return $this->hasOne(Graduation::class, 'student_id');
    }

    /**
     * Resolve the student's 4-digit cohort entry year from their entry academic period.
     */
    public function getCohortYear(): int
    {
        $this->loadMissing('entryPeriod');

        if ($this->entryPeriod !== null) {
            if (preg_match('/^(\d{4})/', (string) $this->entryPeriod->code, $matches) === 1) {
                return (int) $matches[1];
            }

            if (preg_match('/^(\d{4})/', (string) $this->entryPeriod->academic_year, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return (int) now()->format('Y');
    }
}
