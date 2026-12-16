<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefSupervisingInstitution;
use App\Services\Academic\UniversityProfileSyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Institutional master profile (Data Perguruan Tinggi) for SIM Akademik,
 * automatically synchronized with root RefWorkUnit and SystemSetting entries on save.
 */
class UniversityProfile extends Model
{
    use LogsActivity;

    public const TYPE_UNIVERSITAS = 'universitas';

    public const TYPE_INSTITUT = 'institut';

    public const TYPE_SEKOLAH_TINGGI = 'sekolah_tinggi';

    public const TYPE_POLITEKNIK = 'politeknik';

    public const TYPE_AKADEMI = 'akademi';

    public const TYPE_AKADEMI_KOMUNITAS = 'akademi_komunitas';

    /**
     * Supported PDDikti higher education institution types.
     *
     * @var list<string>
     */
    public const INSTITUTION_TYPES = [
        self::TYPE_UNIVERSITAS,
        self::TYPE_INSTITUT,
        self::TYPE_SEKOLAH_TINGGI,
        self::TYPE_POLITEKNIK,
        self::TYPE_AKADEMI,
        self::TYPE_AKADEMI_KOMUNITAS,
    ];

    public const RANK_UNGGUL = 'unggul';

    public const RANK_BAIK_SEKALI = 'baik_sekali';

    public const RANK_BAIK = 'baik';

    public const RANK_A = 'a';

    public const RANK_B = 'b';

    public const RANK_C = 'c';

    public const RANK_TIDAK_TERAKREDITASI = 'tidak_terakreditasi';

    /**
     * Supported institutional accreditation ranks.
     *
     * @var list<string>
     */
    public const ACCREDITATION_RANKS = [
        self::RANK_UNGGUL,
        self::RANK_BAIK_SEKALI,
        self::RANK_BAIK,
        self::RANK_A,
        self::RANK_B,
        self::RANK_C,
        self::RANK_TIDAK_TERAKREDITASI,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'university_profiles';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'unit_code',
        'name',
        'name_en',
        'short_name',
        'institution_type',
        'ref_supervising_institution_id',
        'established_period_id',
        'establishment_decree_number',
        'establishment_decree_date',
        'rector_name',
        'vice_rector_1_name',
        'vice_rector_2_name',
        'vice_rector_3_name',
        'vice_rector_4_name',
        'accreditation_agency',
        'accreditation_rank',
        'accreditation_score',
        'accreditation_decree_number',
        'accreditation_decree_date',
        'accreditation_valid_from',
        'accreditation_valid_until',
        'accreditation_certificate_path',
        'vision',
        'mission',
        'address',
        'phone',
        'email',
        'website',
        'fax',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'establishment_decree_date' => 'date',
            'accreditation_decree_date' => 'date',
            'accreditation_valid_from' => 'date',
            'accreditation_valid_until' => 'date',
        ];
    }

    /**
     * Register model lifecycle hooks to synchronize root RefWorkUnit and SystemSetting entries.
     */
    protected static function booted(): void
    {
        static::saved(static function (self $profile): void {
            app(UniversityProfileSyncService::class)->syncFromProfile($profile);
        });
    }

    /**
     * Configure activity logging options for university profile changes.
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
     * Get the supervising institution (Lembaga Naungan) for this university.
     *
     * @return BelongsTo<RefSupervisingInstitution, $this>
     */
    public function supervisingInstitution(): BelongsTo
    {
        return $this->belongsTo(RefSupervisingInstitution::class, 'ref_supervising_institution_id');
    }

    /**
     * Get the academic period when the institution was established.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function establishedPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'established_period_id');
    }

    /**
     * Return localized PDDikti institution type select options.
     *
     * @return array<string, string>
     */
    public static function institutionTypeOptions(): array
    {
        $options = [];

        foreach (self::INSTITUTION_TYPES as $type) {
            $options[$type] = __('academic.university_profile.institution_types.'.$type);
        }

        return $options;
    }

    /**
     * Resolve the localized label for an institution type value.
     */
    public static function institutionTypeLabel(?string $type): ?string
    {
        if (blank($type)) {
            return null;
        }

        $options = self::institutionTypeOptions();

        return $options[$type] ?? $type;
    }

    /**
     * Return localized accreditation rank select options.
     *
     * @return array<string, string>
     */
    public static function accreditationRankOptions(): array
    {
        $options = [];

        foreach (self::ACCREDITATION_RANKS as $rank) {
            $options[$rank] = __('academic.university_profile.accreditation_ranks.'.$rank);
        }

        return $options;
    }

    /**
     * Resolve the localized label for an accreditation rank value.
     */
    public static function accreditationRankLabel(?string $rank): ?string
    {
        if (blank($rank)) {
            return null;
        }

        $options = self::accreditationRankOptions();

        return $options[$rank] ?? $rank;
    }

    /**
     * Resolve a Filament badge color for an accreditation rank value.
     */
    public static function accreditationRankColor(?string $rank): string
    {
        return match ($rank) {
            self::RANK_UNGGUL, self::RANK_A => 'success',
            self::RANK_BAIK_SEKALI, self::RANK_B => 'info',
            self::RANK_BAIK, self::RANK_C => 'warning',
            self::RANK_TIDAK_TERAKREDITASI => 'danger',
            default => 'gray',
        };
    }

    /**
     * Format the established academic period label for read-only display.
     */
    public function getEstablishedPeriodLabelAttribute(): ?string
    {
        $period = $this->establishedPeriod;

        if (! $period instanceof AcademicPeriod) {
            return null;
        }

        return sprintf('%s — %s', $period->code, $period->name);
    }
}
