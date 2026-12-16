<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for university education levels (Tingkat Pendidikan Universitas / Jenjang).
 */
class RefUniversityEducationLevel extends Model
{
    use LogsActivity;

    /**
     * Regulatory RPL transfer credit ratio relative to minimum graduation credits (70%).
     */
    public const RPL_CREDIT_RATIO = 0.70;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_university_education_levels';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'normal_study_semesters' => 8,
        'max_study_semesters' => 14,
        'max_leave_semesters' => 4,
        'max_rpl_transfer_credits' => 100,
        'min_graduation_credits' => 144,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'degree_code',
        'degree_name',
        'normal_study_semesters',
        'max_study_semesters',
        'max_leave_semesters',
        'max_rpl_transfer_credits',
        'min_graduation_credits',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'normal_study_semesters' => 'integer',
            'max_study_semesters' => 'integer',
            'max_leave_semesters' => 'integer',
            'max_rpl_transfer_credits' => 'integer',
            'min_graduation_credits' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for university education levels.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Calculate the maximum RPL transfer credits as 70% of minimum graduation credits.
     */
    public static function calculateMaxRplCredits(int|float|string|null $minGraduationCredits): int
    {
        if (! is_numeric($minGraduationCredits)) {
            return 0;
        }

        return max(0, (int) round((float) $minGraduationCredits * self::RPL_CREDIT_RATIO));
    }

    /**
     * Format the combined degree level display label ("{degree_code} - {degree_name}").
     */
    public function getDisplayLabelAttribute(): string
    {
        return sprintf('%s - %s', $this->degree_code, $this->degree_name);
    }
}
