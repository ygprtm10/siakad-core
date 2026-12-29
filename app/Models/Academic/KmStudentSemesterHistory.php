<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-period semester history snapshot (Riwayat Semester) for a Kampus Berdampak student.
 */
class KmStudentSemesterHistory extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'km_student_semester_histories';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => KmStudent::STATUS_ACTIVE,
        'semester_credits' => 0,
        'ips' => 0.00,
        'total_credits' => 0,
        'ipk' => 0.00,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'km_student_id',
        'ref_academic_period_id',
        'status',
        'semester_credits',
        'ips',
        'total_credits',
        'ipk',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'km_student_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'semester_credits' => 'integer',
            'ips' => 'decimal:2',
            'total_credits' => 'integer',
            'ipk' => 'decimal:2',
        ];
    }

    /**
     * Configure activity logging options for semester histories.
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
     * Get the owning Kampus Berdampak student.
     *
     * @return BelongsTo<KmStudent, $this>
     */
    public function kmStudent(): BelongsTo
    {
        return $this->belongsTo(KmStudent::class, 'km_student_id')->withoutUnitScope();
    }

    /**
     * Get the academic period for this semester snapshot.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Resolve localized status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((string) $this->status) {
            KmStudent::STATUS_COMPLETED => __('kampus_berdampak.student_statuses.completed'),
            KmStudent::STATUS_WITHDRAWN => __('kampus_berdampak.student_statuses.withdrawn'),
            KmStudent::STATUS_INACTIVE => __('kampus_berdampak.student_statuses.inactive'),
            default => __('kampus_berdampak.student_statuses.active'),
        };
    }
}
