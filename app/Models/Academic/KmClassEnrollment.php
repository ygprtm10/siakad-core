<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student enrollment and grading record for a Kampus Berdampak class.
 * Powers KRS Mahasiswa, Peserta Kelas, Nilai Perkuliahan, KHS Mahasiswa, and KM reports.
 */
class KmClassEnrollment extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'km_class_enrollments';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'km_class_id',
        'km_student_id',
        'numeric_score',
        'letter_grade',
        'grade_point',
        'is_passed',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'km_class_id' => 'integer',
            'km_student_id' => 'integer',
            'numeric_score' => 'decimal:2',
            'grade_point' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for class enrollments.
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
     * Get the owning Kampus Berdampak class.
     *
     * @return BelongsTo<KmClass, $this>
     */
    public function kmClass(): BelongsTo
    {
        return $this->belongsTo(KmClass::class, 'km_class_id')->withoutUnitScope();
    }

    /**
     * Get the enrolled Kampus Berdampak student.
     *
     * @return BelongsTo<KmStudent, $this>
     */
    public function kmStudent(): BelongsTo
    {
        return $this->belongsTo(KmStudent::class, 'km_student_id')->withoutUnitScope();
    }

    /**
     * Compute weighted grade points (grade_point * course credits) for KHS & reports.
     */
    public function getWeightedGradePointsAttribute(): float
    {
        if ($this->grade_point === null) {
            return 0.0;
        }

        $credits = (int) ($this->kmClass?->effective_credits ?? 0);

        return round((float) $this->grade_point * $credits, 2);
    }
}
