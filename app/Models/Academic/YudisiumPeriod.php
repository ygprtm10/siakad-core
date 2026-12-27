<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Yudisium registration and graduation eligibility period configuration
 * powering SIM Akademik Perkuliahan > Data Yudisium.
 */
class YudisiumPeriod extends Model
{
    use LogsActivity;

    protected $table = 'yudisium_periods';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'min_passed_credits' => 144,
        'min_ipk' => 3.00,
        'is_active' => true,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'ref_academic_period_id',
        'registration_start_date',
        'registration_end_date',
        'yudisium_date',
        'min_passed_credits',
        'min_ipk',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'registration_start_date' => 'date',
            'registration_end_date' => 'date',
            'yudisium_date' => 'date',
            'min_passed_credits' => 'integer',
            'min_ipk' => 'decimal:2',
            'is_active' => 'boolean',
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
     * @return HasMany<YudisiumApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(YudisiumApplication::class, 'yudisium_period_id');
    }

    /**
     * Determine whether this yudisium period is currently open/ongoing.
     */
    public function isOngoing(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->registration_end_date === null) {
            return true;
        }

        return ! now()->startOfDay()->gt($this->registration_end_date->copy()->endOfDay());
    }

    /**
     * Formatted dropdown display label combining academic period and yudisium period name.
     */
    public function getDisplayLabelAttribute(): string
    {
        $periodName = $this->academicPeriod?->name;

        return filled($periodName)
            ? sprintf('%s - %s', $periodName, $this->name)
            : (string) $this->name;
    }
}
