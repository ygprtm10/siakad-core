<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Short Semester Period (Periode Semester Pendek / list-semesterpendek)
 * under SIM Akademik Perkuliahan > Semester Pendek.
 */
class ShortSemesterPeriod extends Model
{
    use LogsActivity;

    protected $table = 'short_semester_periods';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'min_applicants' => 0,
        'show_fee_estimation' => false,
        'is_active' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'academic_year',
        'name',
        'short_name',
        'offering_start_date',
        'offering_end_date',
        'lecture_start_date',
        'lecture_end_date',
        'min_applicants',
        'show_fee_estimation',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offering_start_date' => 'date',
            'offering_end_date' => 'date',
            'lecture_start_date' => 'date',
            'lecture_end_date' => 'date',
            'min_applicants' => 'integer',
            'show_fee_estimation' => 'boolean',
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
     * Offered courses belonging to this short semester period.
     *
     * @return HasMany<ShortSemesterCourse, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(ShortSemesterCourse::class, 'short_semester_period_id');
    }

    /**
     * Student-level participant summaries belonging to this short semester period.
     *
     * @return HasMany<ShortSemesterParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ShortSemesterParticipant::class, 'short_semester_period_id');
    }

    /**
     * Formatted offering date range ("dd-mm-YYYY - dd-mm-YYYY") or empty string when unset.
     */
    public function getOfferingDateRangeAttribute(): string
    {
        if ($this->offering_start_date !== null && $this->offering_end_date !== null) {
            return sprintf(
                '%s - %s',
                $this->offering_start_date->format('d-m-Y'),
                $this->offering_end_date->format('d-m-Y'),
            );
        }

        if ($this->offering_start_date !== null) {
            return $this->offering_start_date->format('d-m-Y');
        }

        if ($this->offering_end_date !== null) {
            return $this->offering_end_date->format('d-m-Y');
        }

        return '';
    }

    /**
     * Formatted lecture date range ("dd-mm-YYYY - dd-mm-YYYY") or empty string when unset.
     */
    public function getLectureDateRangeAttribute(): string
    {
        if ($this->lecture_start_date !== null && $this->lecture_end_date !== null) {
            return sprintf(
                '%s - %s',
                $this->lecture_start_date->format('d-m-Y'),
                $this->lecture_end_date->format('d-m-Y'),
            );
        }

        if ($this->lecture_start_date !== null) {
            return $this->lecture_start_date->format('d-m-Y');
        }

        if ($this->lecture_end_date !== null) {
            return $this->lecture_end_date->format('d-m-Y');
        }

        return '';
    }
}
