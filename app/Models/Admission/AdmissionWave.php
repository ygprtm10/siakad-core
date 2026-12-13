<?php

namespace App\Models\Admission;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Admission registration wave/period configuration including fees and NIM prefix sequence settings.
 */
class AdmissionWave extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_waves';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'academic_period_id',
        'code',
        'name',
        'wave_number',
        'degree_level',
        'short_summary',
        'selection_schedule',
        'brochure_url',
        'start_date',
        'end_date',
        'start_lecture_date',
        'registration_fee',
        'reregistration_fee',
        'nim_prefix',
        'nim_sequence_length',
        'nim_last_sequence',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wave_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'start_lecture_date' => 'date',
            'registration_fee' => 'decimal:2',
            'reregistration_fee' => 'decimal:2',
            'nim_sequence_length' => 'integer',
            'nim_last_sequence' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the live registration window status ('open', 'upcoming', or 'closed').
     */
    public function resolveScheduleStatus(): string
    {
        $today = now()->startOfDay();

        if ($this->start_date !== null && $today->lt($this->start_date->copy()->startOfDay())) {
            return 'upcoming';
        }

        if ($this->end_date !== null && $today->gt($this->end_date->copy()->endOfDay())) {
            return 'closed';
        }

        return 'open';
    }

    /**
     * Configure activity logging options for admission waves.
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
     * Get the target academic period for this admission wave.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get all registration period tracks linked to this admission wave.
     *
     * @return HasMany<AdmissionTrack, $this>
     */
    public function tracks(): HasMany
    {
        return $this->hasMany(AdmissionTrack::class, 'admission_wave_id');
    }

    /**
     * Get all applicants registered in this admission wave.
     *
     * @return HasMany<Applicant, $this>
     */
    public function applicants(): HasMany
    {
        return $this->hasMany(Applicant::class, 'admission_wave_id');
    }

    /**
     * Scope query to active admission waves.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
