<?php

namespace App\Models\Admission;

use App\Enums\ApplicantStatus;
use App\Enums\Gender;
use App\Models\Academic\Student;
use App\Models\Finance\Invoice;
use App\Models\Reference\Region;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Admission applicant record storing full Neo Feeder-compatible biodata and 2-stage enrollment state.
 */
class Applicant extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_applicants';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'admission_wave_id',
        'admission_track_id',
        'registration_number',
        'full_name',
        'national_id_number',
        'national_student_id',
        'gender',
        'birth_place',
        'birth_date',
        'nationality',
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
        'school_province_id',
        'school_regency_id',
        'school_type',
        'school_npsn_name',
        'school_major',
        'high_school_name',
        'graduation_year',
        'first_choice_program_id',
        'second_choice_program_id',
        'second_study_program_id',
        'accepted_program_id',
        'selection_score',
        'selection_notes',
        'status',
        'submitted_at',
        'verified_at',
        'verified_by',
        'passed_at',
        'is_reregistered',
        'reregistered_at',
        'nim',
        'nim_generated_at',
        'student_id',
        'enrolled_at',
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
            'graduation_year' => 'integer',
            'selection_score' => 'decimal:2',
            'status' => ApplicantStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'passed_at' => 'datetime',
            'is_reregistered' => 'boolean',
            'reregistered_at' => 'datetime',
            'nim_generated_at' => 'datetime',
            'enrolled_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for applicants.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the applicant portal user account.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the admission wave for this applicant.
     *
     * @return BelongsTo<AdmissionWave, $this>
     */
    public function wave(): BelongsTo
    {
        return $this->belongsTo(AdmissionWave::class, 'admission_wave_id');
    }

    /**
     * Get the admission entry track for this applicant.
     *
     * @return BelongsTo<AdmissionTrack, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(AdmissionTrack::class, 'admission_track_id');
    }

    /**
     * Get the applicant's religion reference.
     *
     * @return BelongsTo<Religion, $this>
     */
    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class, 'religion_id');
    }

    /**
     * Get the applicant's province region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function provinceRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'province_region_id');
    }

    /**
     * Get the applicant's regency/city region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function regencyRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regency_region_id');
    }

    /**
     * Get the applicant's district region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function districtRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'district_region_id');
    }

    /**
     * Get the first-choice study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function firstChoiceProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'first_choice_program_id')->withoutUnitScope();
    }

    /**
     * Get the second-choice study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function secondChoiceProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'second_choice_program_id')->withoutUnitScope();
    }

    /**
     * Get the accepted study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function acceptedProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'accepted_program_id')->withoutUnitScope();
    }

    /**
     * Get the administrator who verified this applicant.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the enrolled student record created during Stage B enrollment.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get all uploaded documents belonging to this applicant.
     *
     * @return HasMany<ApplicantDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class, 'applicant_id');
    }

    /**
     * Get all finance invoices belonging to this applicant.
     *
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'applicant_id');
    }

    /**
     * Determine whether applicant biodata can still be edited by the applicant.
     */
    public function isEditableByApplicant(): bool
    {
        return $this->status === ApplicantStatus::Draft;
    }
}
