<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for high-school subjects used in report card selection (Mata Pelajaran).
 */
class RefSchoolSubject extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_school_subjects';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
    ];

    /**
     * Configure activity logging options for school subject references.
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
     * Get report card assessment criteria linked to this school subject.
     *
     * @return HasMany<RefReportCardAssessment, $this>
     */
    public function reportCardAssessments(): HasMany
    {
        return $this->hasMany(RefReportCardAssessment::class, 'ref_school_subject_id');
    }
}
