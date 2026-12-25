<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * 1-to-1 student admission history profile (Riwayat Pendaftaran) on academic_students,
 * structured to bridge future /spmb enrollment synchronization cleanly.
 */
class StudentAdmissionProfile extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_admission_profiles';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_account_active' => true,
        'is_finalized' => true,
        'is_online_registration' => true,
        'is_kip_recipient' => false,
        'country' => 'IDN - Indonesia',
        'has_pesantren_history' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'applicant_code',
        'program_type',
        'admission_period_label',
        'registered_at',
        'account_activated_at',
        'is_account_active',
        'is_finalized',
        'is_online_registration',
        'is_kip_recipient',
        'recommender_name',
        'nik',
        'kk_number',
        'email',
        'telephone',
        'mobile_phone',
        'nisn',
        'npsn',
        'address',
        'rt',
        'rw',
        'hamlet',
        'regency_city',
        'country',
        'postal_code',
        'has_pesantren_history',
        'pesantren_name',
        'pesantren_duration_years',
        'pesantren_address',
        'occupation',
        'workplace',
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
            'registered_at' => 'datetime',
            'account_activated_at' => 'datetime',
            'is_account_active' => 'boolean',
            'is_finalized' => 'boolean',
            'is_online_registration' => 'boolean',
            'is_kip_recipient' => 'boolean',
            'has_pesantren_history' => 'boolean',
            'pesantren_duration_years' => 'integer',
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
