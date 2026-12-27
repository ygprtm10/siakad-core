<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Graduation ceremony period (Periode Wisuda) under
 * SIM Akademik Perkuliahan > Data Wisuda > Periode Wisuda (list-wisuda).
 */
class GraduationPeriod extends Model
{
    use LogsActivity;

    protected $table = 'graduation_periods';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'ref_academic_period_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Eligible yudisium periods attached to this graduation ceremony (Periode Peserta Yudisium).
     *
     * @return BelongsToMany<YudisiumPeriod, $this>
     */
    public function yudisiumPeriods(): BelongsToMany
    {
        return $this->belongsToMany(
            YudisiumPeriod::class,
            'graduation_period_yudisium_period',
            'graduation_period_id',
            'yudisium_period_id',
        )->withTimestamps();
    }

    /**
     * Ceremony session groups belonging to this graduation period (Kelompok Wisuda).
     *
     * @return HasMany<GraduationGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(GraduationGroup::class, 'graduation_period_id')
            ->orderBy('ceremony_date')
            ->orderBy('start_time')
            ->orderBy('id');
    }

    /**
     * Participants registered for this graduation period (Peserta Wisuda).
     *
     * @return HasMany<GraduationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(GraduationParticipant::class, 'graduation_period_id');
    }
}
