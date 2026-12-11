<?php

namespace App\Models\Finance;

use App\Models\Academic\Student;
use App\Models\Admission\Applicant;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Assigns a structured scholarship scheme to a student or applicant over an academic period range.
 */
class StudentScholarship extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'finance_student_scholarships';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'scholarship_id',
        'student_id',
        'applicant_id',
        'start_period_id',
        'end_period_id',
        'is_active',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for student scholarship assignments.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('finance')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Scope query to active scholarship assignments.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Determine whether this scholarship assignment applies to a given academic period.
     */
    public function appliesToPeriod(AcademicPeriod $period): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $this->loadMissing(['scholarship', 'startPeriod', 'endPeriod']);

        if ($this->scholarship === null || ! $this->scholarship->is_active) {
            return false;
        }

        if ($this->startPeriod === null || strcmp($period->code, $this->startPeriod->code) < 0) {
            return false;
        }

        if ($this->endPeriod !== null && strcmp($period->code, $this->endPeriod->code) > 0) {
            return false;
        }

        return true;
    }

    /**
     * Get the assigned scholarship scheme.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class, 'scholarship_id');
    }

    /**
     * Get the enrolled student receiving this scholarship.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the admission applicant linked to this scholarship, if any.
     *
     * @return BelongsTo<Applicant, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class, 'applicant_id');
    }

    /**
     * Get the first academic period in which this scholarship takes effect.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function startPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'start_period_id');
    }

    /**
     * Get the final academic period in which this scholarship applies, if bounded.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function endPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'end_period_id');
    }
}
