<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Performance Indicator (IK — Indikator Kinerja) belonging to a StudyProgramCpl.
 */
class StudyProgramCplIndicator extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'study_program_cpl_indicators';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_cpl_id',
        'code',
        'description_id',
        'description_en',
        'category',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'study_program_cpl_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options.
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
     * Get the owning StudyProgramCpl record.
     *
     * @return BelongsTo<StudyProgramCpl, $this>
     */
    public function cpl(): BelongsTo
    {
        return $this->belongsTo(StudyProgramCpl::class, 'study_program_cpl_id');
    }
}
