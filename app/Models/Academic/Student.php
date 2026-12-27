<?php

namespace App\Models\Academic;

use App\Casts\GenderCast;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Concerns\HasUnitScope;
use App\Models\Finance\Invoice;
use App\Models\Finance\StudentScholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\RefSchool;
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
 * Academic student master record with full SEVIMA 5-tab biodata and Neo Feeder PDDikti compatibility.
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
     * Default attribute values aligned with SEVIMA student master defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'status_code' => 'A',
        'is_biodata_valid' => false,
        'current_semester' => 1,
        'semester_credits' => 0,
        'total_credits' => 0,
        'gpa' => 0.00,
        'recognized_transfer_credits' => 0,
        'citizenship' => 'Indonesia',
        'domicile_same_as_ktp' => true,
        'father_can_login' => false,
        'mother_can_login' => false,
        'guardian_can_login' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'study_program_id',
        'ref_study_program_id',
        'curriculum_id',
        'entry_period_id',
        'advisor_lecturer_id',
        'academic_advisor_id',
        'nim',
        'full_name',
        'address',
        'activity_points',
        'photo_path',
        'concentration',
        'entry_period_code',
        'cohort_year',
        'curriculum_year',
        'lecture_system_id',
        'learning_system',
        'student_class_id',
        'class_group',
        'registration_type_id',
        'ref_registration_type_id',
        'admission_track_id',
        'admission_wave_id',
        'entry_date',
        'reregistration_date',
        'special_needs',
        'status',
        'status_code',
        'is_biodata_valid',
        'campus_name',
        'current_semester',
        'semester_credits',
        'total_credits',
        'gpa',
        'national_id_number',
        'national_student_id',
        'gender',
        'birth_place',
        'birth_date',
        'religion_id',
        'ref_religion_id',
        'ethnicity',
        'weight_kg',
        'height_cm',
        'blood_type',
        'transportation',
        'phone',
        'mobile_phone',
        'phone_ownership',
        'email',
        'campus_email',
        'personal_email',
        'citizenship',
        'nik',
        'passport_number',
        'family_card_number',
        'npwp',
        'kps_number',
        'marital_status',
        'ref_almamater_size_id',
        'birth_certificate_path',
        'ref_occupation_id',
        'employer_name',
        'ref_income_bracket_id',
        'bank_account_number',
        'bank_account_name',
        'bank_name',
        'province_region_id',
        'regency_region_id',
        'district_region_id',
        'feeder_region_id',
        'village',
        'rt',
        'rw',
        'street_address',
        'postal_code',
        'ktp_address',
        'ktp_rt',
        'ktp_rw',
        'ktp_hamlet',
        'ktp_village',
        'ktp_province_id',
        'ktp_regency_id',
        'ktp_district_id',
        'ktp_postal_code',
        'domicile_same_as_ktp',
        'domicile_address',
        'domicile_rt',
        'domicile_rw',
        'domicile_hamlet',
        'domicile_village',
        'domicile_province_id',
        'domicile_regency_id',
        'domicile_district_id',
        'domicile_postal_code',
        'residence_status',
        'father_name',
        'father_nik',
        'father_birth_date',
        'father_life_status',
        'father_kinship_status',
        'father_education_level',
        'father_ref_occupation_id',
        'father_ref_income_bracket_id',
        'father_address',
        'father_phone',
        'father_email',
        'father_can_login',
        'mother_name',
        'mother_nik',
        'mother_birth_date',
        'mother_life_status',
        'mother_kinship_status',
        'mother_education_level',
        'mother_ref_occupation_id',
        'mother_ref_income_bracket_id',
        'mother_address',
        'mother_phone',
        'mother_email',
        'mother_can_login',
        'guardian_name',
        'guardian_nik',
        'guardian_birth_date',
        'guardian_life_status',
        'guardian_kinship_status',
        'guardian_education_level',
        'guardian_occupation_id',
        'guardian_income_bracket_id',
        'guardian_address',
        'guardian_phone',
        'guardian_email',
        'guardian_can_login',
        'origin_education_level',
        'school_province_id',
        'school_regency_id',
        'ref_school_id',
        'school_address',
        'school_phone',
        'diploma_number',
        'nisn',
        'diploma_file_path',
        'origin_nim',
        'transfer_status',
        'transfer_type',
        'origin_university',
        'origin_study_program',
        'origin_ipk',
        'recognized_transfer_credits',
        'previous_study_program_id',
        'transferred_at',
        'feeder_financing_code',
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
            'gender' => GenderCast::class,
            'birth_date' => 'date',
            'entry_date' => 'date',
            'reregistration_date' => 'date',
            'father_birth_date' => 'date',
            'mother_birth_date' => 'date',
            'guardian_birth_date' => 'date',
            'status' => StudentStatus::class,
            'status_code' => StudentStatusCode::class,
            'cohort_year' => 'integer',
            'lecture_system_id' => 'integer',
            'student_class_id' => 'integer',
            'current_semester' => 'integer',
            'semester_credits' => 'integer',
            'total_credits' => 'integer',
            'gpa' => 'decimal:2',
            'origin_ipk' => 'decimal:2',
            'recognized_transfer_credits' => 'integer',
            'previous_study_program_id' => 'integer',
            'transferred_at' => 'datetime',
            'activity_points' => 'decimal:2',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'is_biodata_valid' => 'boolean',
            'domicile_same_as_ktp' => 'boolean',
            'father_can_login' => 'boolean',
            'mother_can_login' => 'boolean',
            'guardian_can_login' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Keep SEVIMA-enriched columns and legacy Neo Feeder columns synchronized automatically on save.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $student): void {
            // Study program bidirectional sync
            if ($student->isDirty('ref_study_program_id') && $student->ref_study_program_id !== null) {
                $student->study_program_id = $student->ref_study_program_id;
            } elseif ($student->study_program_id !== null) {
                $student->ref_study_program_id = $student->study_program_id;
            } elseif ($student->ref_study_program_id !== null) {
                $student->study_program_id = $student->ref_study_program_id;
            }

            // Academic advisor bidirectional sync (advisor_lecturer_id <-> academic_advisor_id)
            if ($student->isDirty('academic_advisor_id')) {
                $student->advisor_lecturer_id = $student->academic_advisor_id;
            } elseif ($student->isDirty('advisor_lecturer_id')) {
                $student->academic_advisor_id = $student->advisor_lecturer_id;
            } elseif ($student->academic_advisor_id === null && $student->advisor_lecturer_id !== null) {
                $student->academic_advisor_id = $student->advisor_lecturer_id;
            } elseif ($student->advisor_lecturer_id === null && $student->academic_advisor_id !== null) {
                $student->advisor_lecturer_id = $student->academic_advisor_id;
            }

            // Keep compact address synced with primary street/domicile/KTP address when empty
            if (blank($student->address)) {
                $student->address = $student->domicile_address
                    ?: ($student->ktp_address ?: $student->street_address);
            }

            // Registration type bidirectional sync
            if ($student->isDirty('ref_registration_type_id') && $student->ref_registration_type_id !== null) {
                $student->registration_type_id = $student->ref_registration_type_id;
            } elseif ($student->isDirty('registration_type_id') && $student->registration_type_id !== null) {
                $student->ref_registration_type_id = $student->registration_type_id;
            } elseif ($student->ref_registration_type_id === null && $student->registration_type_id !== null) {
                $student->ref_registration_type_id = $student->registration_type_id;
            } elseif ($student->registration_type_id === null && $student->ref_registration_type_id !== null) {
                $student->registration_type_id = $student->ref_registration_type_id;
            }

            // Religion bidirectional sync
            if ($student->isDirty('ref_religion_id') && $student->ref_religion_id !== null) {
                $student->religion_id = $student->ref_religion_id;
            } elseif ($student->isDirty('religion_id') && $student->religion_id !== null) {
                $student->ref_religion_id = $student->religion_id;
            } elseif ($student->ref_religion_id === null && $student->religion_id !== null) {
                $student->ref_religion_id = $student->religion_id;
            } elseif ($student->religion_id === null && $student->ref_religion_id !== null) {
                $student->religion_id = $student->ref_religion_id;
            }

            // National ID (NIK) & NISN bidirectional sync
            if ($student->isDirty('nik') && filled($student->nik)) {
                $student->national_id_number = substr((string) $student->nik, 0, 16);
            } elseif ($student->isDirty('national_id_number') && filled($student->national_id_number)) {
                $student->nik = (string) $student->national_id_number;
            } elseif (blank($student->nik) && filled($student->national_id_number)) {
                $student->nik = (string) $student->national_id_number;
            }

            if ($student->isDirty('nisn') && filled($student->nisn)) {
                $student->national_student_id = substr((string) $student->nisn, 0, 20);
            } elseif ($student->isDirty('national_student_id') && filled($student->national_student_id)) {
                $student->nisn = (string) $student->national_student_id;
            } elseif (blank($student->nisn) && filled($student->national_student_id)) {
                $student->nisn = (string) $student->national_student_id;
            }

            // Email sync
            if (blank($student->email)) {
                $student->email = $student->campus_email ?: $student->personal_email;
            } elseif (blank($student->campus_email) && blank($student->personal_email)) {
                $student->campus_email = $student->email;
            }

            // KTP & legacy address columns bidirectional sync
            self::syncAttributePair($student, 'ktp_address', 'street_address');
            self::syncAttributePair($student, 'ktp_rt', 'rt');
            self::syncAttributePair($student, 'ktp_rw', 'rw');
            self::syncAttributePair($student, 'ktp_village', 'village');
            self::syncAttributePair($student, 'ktp_postal_code', 'postal_code');
            self::syncAttributePair($student, 'ktp_province_id', 'province_region_id');
            self::syncAttributePair($student, 'ktp_regency_id', 'regency_region_id');
            self::syncAttributePair($student, 'ktp_district_id', 'district_region_id');

            // Mirror KTP to Domicile when domicile_same_as_ktp is checked
            if ($student->domicile_same_as_ktp) {
                $student->domicile_address = $student->ktp_address;
                $student->domicile_rt = $student->ktp_rt;
                $student->domicile_rw = $student->ktp_rw;
                $student->domicile_hamlet = $student->ktp_hamlet;
                $student->domicile_village = $student->ktp_village;
                $student->domicile_province_id = $student->ktp_province_id;
                $student->domicile_regency_id = $student->ktp_regency_id;
                $student->domicile_district_id = $student->ktp_district_id;
                $student->domicile_postal_code = $student->ktp_postal_code;
            }

            // Status <-> Status Code sync
            $statusCodeEnum = $student->status_code instanceof StudentStatusCode
                ? $student->status_code
                : (is_string($student->status_code) ? StudentStatusCode::tryFrom($student->status_code) : null);

            $legacyStatusEnum = $student->status instanceof StudentStatus
                ? $student->status
                : (is_string($student->status) ? StudentStatus::tryFrom($student->status) : null);

            if ($student->isDirty('status_code') && $statusCodeEnum !== null) {
                $student->status = $statusCodeEnum->toLegacyStudentStatus();
            } elseif ($student->isDirty('status') && $legacyStatusEnum !== null) {
                $student->status_code = StudentStatusCode::fromLegacyStudentStatus($legacyStatusEnum);
            } elseif ($statusCodeEnum === null && $legacyStatusEnum !== null) {
                $student->status_code = StudentStatusCode::fromLegacyStudentStatus($legacyStatusEnum);
            } elseif ($statusCodeEnum !== null && $legacyStatusEnum === null) {
                $student->status = $statusCodeEnum->toLegacyStudentStatus();
            }

            // Entry period code / entry_period_id / cohort_year sync
            if ($student->entry_period_id === null && filled($student->entry_period_code)) {
                $period = AcademicPeriod::query()->where('code', (string) $student->entry_period_code)->first()
                    ?? AcademicPeriod::query()->active()->first()
                    ?? AcademicPeriod::query()->latest('code')->first();

                if ($period !== null) {
                    $student->entry_period_id = $period->getKey();
                }
            }

            if ($student->entry_period_id !== null && (blank($student->entry_period_code) || $student->isDirty('entry_period_id'))) {
                $period = AcademicPeriod::query()->find($student->entry_period_id);

                if ($period !== null) {
                    $student->entry_period_code = $period->code;
                }
            }

            if ($student->cohort_year === null && filled($student->entry_period_code) && preg_match('/^(\d{4})/', (string) $student->entry_period_code, $matches) === 1) {
                $student->cohort_year = (int) $matches[1];
            }

            // Curriculum fallback & curriculum_year derivation
            if ($student->curriculum_id === null && $student->study_program_id !== null) {
                $curriculum = Curriculum::query()
                    ->withoutUnitScope()
                    ->where('study_program_id', $student->study_program_id)
                    ->orderByDesc('is_active')
                    ->orderByDesc('id')
                    ->first()
                    ?? Curriculum::query()->withoutUnitScope()->orderByDesc('id')->first();

                if ($curriculum !== null) {
                    $student->curriculum_id = $curriculum->getKey();
                }
            }

            if (blank($student->curriculum_year) && $student->curriculum_id !== null) {
                $curriculum = Curriculum::query()->withoutUnitScope()->find($student->curriculum_id);

                if ($curriculum !== null && preg_match('/(20\d{2}|19\d{2})/', (string) ($curriculum->code.' '.$curriculum->name), $matches) === 1) {
                    $student->curriculum_year = $matches[1];
                }
            }
        });
    }

    /**
     * Synchronize a SEVIMA attribute with its legacy Neo Feeder counterpart.
     */
    private static function syncAttributePair(self $student, string $primary, string $legacy): void
    {
        if ($student->isDirty($primary) && $student->getAttribute($primary) !== null) {
            $student->setAttribute($legacy, $student->getAttribute($primary));
        } elseif ($student->isDirty($legacy) && $student->getAttribute($legacy) !== null) {
            $student->setAttribute($primary, $student->getAttribute($legacy));
        } elseif ($student->getAttribute($primary) === null && $student->getAttribute($legacy) !== null) {
            $student->setAttribute($primary, $student->getAttribute($legacy));
        } elseif ($student->getAttribute($legacy) === null && $student->getAttribute($primary) !== null) {
            $student->setAttribute($legacy, $student->getAttribute($primary));
        }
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
     * Alias relationship via ref_study_program_id.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function refStudyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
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
     * Get the assigned Academic Advisor employee record (academic_advisor_id).
     *
     * @return BelongsTo<Employee, $this>
     */
    public function academicAdvisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'academic_advisor_id')->withoutUnitScope();
    }

    /**
     * Get all consultation notes recorded for this student.
     *
     * @return HasMany<StudentConsultationNote, $this>
     */
    public function consultationNotes(): HasMany
    {
        return $this->hasMany(StudentConsultationNote::class, 'student_id');
    }

    /**
     * Get the student's lecture system reference (Sistem Kuliah).
     *
     * @return BelongsTo<RefLearningSystem, $this>
     */
    public function lectureSystem(): BelongsTo
    {
        return $this->belongsTo(RefLearningSystem::class, 'lecture_system_id');
    }

    /**
     * Get the student's class section reference (Kelas Mahasiswa).
     *
     * @return BelongsTo<RefClassSection, $this>
     */
    public function studentClass(): BelongsTo
    {
        return $this->belongsTo(RefClassSection::class, 'student_class_id');
    }

    /**
     * Get all lecture class enrollments belonging to this student.
     *
     * @return HasMany<LectureClassEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(LectureClassEnrollment::class, 'student_id');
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
     * Alias relationship via ref_religion_id.
     *
     * @return BelongsTo<Religion, $this>
     */
    public function refReligion(): BelongsTo
    {
        return $this->belongsTo(Religion::class, 'ref_religion_id');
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
     * Alias relationship via ref_registration_type_id.
     *
     * @return BelongsTo<RegistrationType, $this>
     */
    public function refRegistrationType(): BelongsTo
    {
        return $this->belongsTo(RegistrationType::class, 'ref_registration_type_id');
    }

    /**
     * Get the admission track associated with this student.
     *
     * @return BelongsTo<AdmissionTrack, $this>
     */
    public function admissionTrack(): BelongsTo
    {
        return $this->belongsTo(AdmissionTrack::class, 'admission_track_id');
    }

    /**
     * Get the admission wave associated with this student.
     *
     * @return BelongsTo<AdmissionWave, $this>
     */
    public function admissionWave(): BelongsTo
    {
        return $this->belongsTo(AdmissionWave::class, 'admission_wave_id');
    }

    /**
     * Get the almamater jacket size reference.
     *
     * @return BelongsTo<RefAlmamaterSize, $this>
     */
    public function almamaterSize(): BelongsTo
    {
        return $this->belongsTo(RefAlmamaterSize::class, 'ref_almamater_size_id');
    }

    /**
     * Get the student's occupation reference.
     *
     * @return BelongsTo<RefOccupation, $this>
     */
    public function occupation(): BelongsTo
    {
        return $this->belongsTo(RefOccupation::class, 'ref_occupation_id');
    }

    /**
     * Get the student's income bracket reference.
     *
     * @return BelongsTo<RefIncomeBracket, $this>
     */
    public function incomeBracket(): BelongsTo
    {
        return $this->belongsTo(RefIncomeBracket::class, 'ref_income_bracket_id');
    }

    /**
     * Get the province region (legacy).
     *
     * @return BelongsTo<Region, $this>
     */
    public function provinceRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'province_region_id');
    }

    /**
     * Get the regency/city region (legacy).
     *
     * @return BelongsTo<Region, $this>
     */
    public function regencyRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regency_region_id');
    }

    /**
     * Get the district region (legacy).
     *
     * @return BelongsTo<Region, $this>
     */
    public function districtRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'district_region_id');
    }

    /**
     * Get the KTP province region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function ktpProvince(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'ktp_province_id');
    }

    /**
     * Get the KTP regency/city region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function ktpRegency(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'ktp_regency_id');
    }

    /**
     * Get the KTP district region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function ktpDistrict(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'ktp_district_id');
    }

    /**
     * Get the domicile province region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function domicileProvince(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'domicile_province_id');
    }

    /**
     * Get the domicile regency/city region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function domicileRegency(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'domicile_regency_id');
    }

    /**
     * Get the domicile district region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function domicileDistrict(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'domicile_district_id');
    }

    /**
     * Get father's occupation reference.
     *
     * @return BelongsTo<RefOccupation, $this>
     */
    public function fatherOccupation(): BelongsTo
    {
        return $this->belongsTo(RefOccupation::class, 'father_ref_occupation_id');
    }

    /**
     * Get father's income bracket reference.
     *
     * @return BelongsTo<RefIncomeBracket, $this>
     */
    public function fatherIncomeBracket(): BelongsTo
    {
        return $this->belongsTo(RefIncomeBracket::class, 'father_ref_income_bracket_id');
    }

    /**
     * Get mother's occupation reference.
     *
     * @return BelongsTo<RefOccupation, $this>
     */
    public function motherOccupation(): BelongsTo
    {
        return $this->belongsTo(RefOccupation::class, 'mother_ref_occupation_id');
    }

    /**
     * Get mother's income bracket reference.
     *
     * @return BelongsTo<RefIncomeBracket, $this>
     */
    public function motherIncomeBracket(): BelongsTo
    {
        return $this->belongsTo(RefIncomeBracket::class, 'mother_ref_income_bracket_id');
    }

    /**
     * Get guardian's occupation reference.
     *
     * @return BelongsTo<RefOccupation, $this>
     */
    public function guardianOccupation(): BelongsTo
    {
        return $this->belongsTo(RefOccupation::class, 'guardian_occupation_id');
    }

    /**
     * Get guardian's income bracket reference.
     *
     * @return BelongsTo<RefIncomeBracket, $this>
     */
    public function guardianIncomeBracket(): BelongsTo
    {
        return $this->belongsTo(RefIncomeBracket::class, 'guardian_income_bracket_id');
    }

    /**
     * Get origin school province region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function schoolProvince(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'school_province_id');
    }

    /**
     * Get origin school regency/city region.
     *
     * @return BelongsTo<Region, $this>
     */
    public function schoolRegency(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'school_regency_id');
    }

    /**
     * Get the origin school master record.
     *
     * @return BelongsTo<RefSchool, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(RefSchool::class, 'ref_school_id');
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
     * Get all final thesis records (Data Tugas Akhir) belonging to this student.
     *
     * @return HasMany<FinalThesis, $this>
     */
    public function finalTheses(): HasMany
    {
        return $this->hasMany(FinalThesis::class, 'student_id')->orderByDesc('id');
    }

    /**
     * Get all yudisium applications (Data Yudisium) belonging to this student.
     *
     * @return HasMany<YudisiumApplication, $this>
     */
    public function yudisiumApplications(): HasMany
    {
        return $this->hasMany(YudisiumApplication::class, 'student_id')->orderByDesc('id');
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
     * Get the 1-to-1 admission history profile (Riwayat Pendaftaran) for this student.
     *
     * @return HasOne<StudentAdmissionProfile, $this>
     */
    public function admissionProfile(): HasOne
    {
        return $this->hasOne(StudentAdmissionProfile::class, 'student_id');
    }

    /**
     * Get the 1-to-1 graduation ceremony participant record (Wisuda) for this student.
     *
     * @return HasOne<StudentGraduation, $this>
     */
    public function studentGraduation(): HasOne
    {
        return $this->hasOne(StudentGraduation::class, 'student_id');
    }

    /**
     * Get all per-semester status records for this student.
     *
     * @return HasMany<StudentSemesterStatus, $this>
     */
    public function semesterStatuses(): HasMany
    {
        return $this->hasMany(StudentSemesterStatus::class, 'student_id');
    }

    /**
     * Get the latest per-semester status record by semester number and ID.
     *
     * @return HasOne<StudentSemesterStatus, $this>
     */
    public function latestSemesterStatus(): HasOne
    {
        return $this->hasOne(StudentSemesterStatus::class, 'student_id')
            ->ofMany(['semester_number' => 'max', 'id' => 'max']);
    }

    /**
     * Get all study stop / leave / withdrawal requests submitted by this student.
     *
     * @return HasMany<StudentStudyStopRequest, $this>
     */
    public function studyStopRequests(): HasMany
    {
        return $this->hasMany(StudentStudyStopRequest::class, 'student_id')
            ->orderByDesc('requested_at')
            ->orderByDesc('id');
    }

    /**
     * Get all student billing items for Riwayat Keuangan.
     *
     * @return HasMany<StudentBill, $this>
     */
    public function studentBills(): HasMany
    {
        return $this->hasMany(StudentBill::class, 'student_id');
    }

    /**
     * Get all generated Virtual Account / Snap channel-locked payment sessions.
     *
     * @return HasMany<StudentVirtualAccount, $this>
     */
    public function virtualAccounts(): HasMany
    {
        return $this->hasMany(StudentVirtualAccount::class, 'student_id')
            ->orderByDesc('id');
    }

    /**
     * Get all completed student payments for Riwayat Keuangan and Kwitansi Pembayaran.
     *
     * @return HasMany<StudentPayment, $this>
     */
    public function studentPayments(): HasMany
    {
        return $this->hasMany(StudentPayment::class, 'student_id')
            ->orderByDesc('paid_at')
            ->orderByDesc('id');
    }

    /**
     * Get all student study leave / withdrawal / transfer requests (Berhenti Studi).
     *
     * @return HasMany<StudentStudyLeave, $this>
     */
    public function studyLeaves(): HasMany
    {
        return $this->hasMany(StudentStudyLeave::class, 'student_id')
            ->orderByDesc('requested_at')
            ->orderByDesc('id');
    }

    /**
     * Get all transfer student grade conversions (Nilai Konversi).
     *
     * @return HasMany<StudentGradeConversion, $this>
     */
    public function gradeConversions(): HasMany
    {
        return $this->hasMany(StudentGradeConversion::class, 'student_id')
            ->orderBy('origin_course_code')
            ->orderBy('id');
    }

    /**
     * Get the previous study program prior to internal program transfer.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function previousStudyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'previous_study_program_id')->withoutUnitScope();
    }

    /**
     * Get the active exit record (Mahasiswa Keluar) for this student, if any.
     *
     * @return HasOne<StudentExit, $this>
     */
    public function exitRecord(): HasOne
    {
        return $this->hasOne(StudentExit::class, 'student_id');
    }

    /**
     * Get all persisted evaluation snapshots computed for this student.
     *
     * @return HasMany<StudentEvaluationSnapshot, $this>
     */
    public function evaluationSnapshots(): HasMany
    {
        return $this->hasMany(StudentEvaluationSnapshot::class, 'student_id');
    }

    /**
     * Resolve the student's latest semester status record ordered chronologically by academic period code.
     */
    public function resolveLatestSemesterStatus(): ?StudentSemesterStatus
    {
        if ($this->relationLoaded('semesterStatuses')) {
            /** @var StudentSemesterStatus|null $latest */
            $latest = $this->semesterStatuses
                ->sortBy(static fn (StudentSemesterStatus $row): string => sprintf(
                    '%s-%03d-%010d',
                    (string) ($row->academicPeriod?->code ?? ''),
                    (int) $row->semester_number,
                    (int) $row->getKey(),
                ))
                ->last();

            return $latest;
        }

        /** @var StudentSemesterStatus|null $latest */
        $latest = $this->semesterStatuses()
            ->leftJoin('ref_academic_periods', 'ref_academic_periods.id', '=', 'student_semester_statuses.ref_academic_period_id')
            ->select('student_semester_statuses.*')
            ->orderByDesc('ref_academic_periods.code')
            ->orderByDesc('student_semester_statuses.semester_number')
            ->orderByDesc('student_semester_statuses.id')
            ->first();

        return $latest;
    }

    /**
     * Resolve the student's 4-digit cohort entry year from cohort_year or entry academic period.
     */
    public function getCohortYear(): int
    {
        if ($this->cohort_year !== null) {
            return (int) $this->cohort_year;
        }

        if (filled($this->entry_period_code) && preg_match('/^(\d{4})/', (string) $this->entry_period_code, $matches) === 1) {
            return (int) $matches[1];
        }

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
