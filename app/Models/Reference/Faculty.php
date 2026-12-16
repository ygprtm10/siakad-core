<?php

namespace App\Models\Reference;

use App\Services\Gate\WorkUnitSyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for academic faculties.
 */
class Faculty extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_faculties';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'name_en',
        'short_name',
        'address',
        'phone',
        'established_period_id',
        'establishment_permit_number',
        'establishment_permit_date',
        'dean_name',
        'vice_dean_1_name',
        'vice_dean_2_name',
        'vice_dean_3_name',
        'vice_dean_4_name',
        'vision',
        'mission',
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
            'establishment_permit_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Keep hierarchical work units synchronized whenever a faculty is saved or deleted.
     */
    protected static function booted(): void
    {
        static::saved(static function (): void {
            app(WorkUnitSyncService::class)->sync();
        });

        static::deleted(static function (): void {
            app(WorkUnitSyncService::class)->sync();
        });
    }

    /**
     * Configure activity logging options for faculties.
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
     * Get the academic period when this faculty was established.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function establishedPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'established_period_id');
    }

    /**
     * Get a formatted display label for the established academic period.
     */
    public function getEstablishedPeriodLabelAttribute(): ?string
    {
        $period = $this->establishedPeriod;

        if (! $period instanceof AcademicPeriod) {
            return null;
        }

        return sprintf('%s — %s', $period->code, $period->name);
    }

    /**
     * Get the study programs belonging to this faculty.
     *
     * @return HasMany<StudyProgram, $this>
     */
    public function studyPrograms(): HasMany
    {
        return $this->hasMany(StudyProgram::class, 'faculty_id');
    }

    /**
     * Get the departments belonging to this faculty.
     *
     * @return HasMany<RefDepartment, $this>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(RefDepartment::class, 'ref_faculty_id');
    }
}
