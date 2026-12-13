<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for university study programs (Prodi Perguruan Tinggi).
 */
class RefUniversityStudyProgram extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_university_study_programs';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_university_id',
        'code',
        'name',
        'ref_education_level_id',
        'address',
        'phone',
    ];

    /**
     * Configure activity logging options for university study program references.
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
     * Get the parent university for this study program.
     *
     * @return BelongsTo<RefUniversity, $this>
     */
    public function university(): BelongsTo
    {
        return $this->belongsTo(RefUniversity::class, 'ref_university_id');
    }

    /**
     * Get the education level associated with this study program.
     *
     * @return BelongsTo<RefEducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(RefEducationLevel::class, 'ref_education_level_id');
    }
}
