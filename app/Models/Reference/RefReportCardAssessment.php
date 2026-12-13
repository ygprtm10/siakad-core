<?php

namespace App\Models\Reference;

use App\Enums\ReportCardAssessmentCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB report card assessment criteria (Penilaian Rapor).
 */
class RefReportCardAssessment extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_report_card_assessments';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'assessment_category',
        'ref_school_subject_id',
        'scoring_notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assessment_category' => ReportCardAssessmentCategory::class,
        ];
    }

    /**
     * Configure activity logging options for report card assessment references.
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
     * Get the school subject associated with this report card assessment criterion.
     *
     * @return BelongsTo<RefSchoolSubject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(RefSchoolSubject::class, 'ref_school_subject_id');
    }
}
