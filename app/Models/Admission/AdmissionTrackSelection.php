<?php

namespace App\Models\Admission;

use App\Models\Reference\RefSelectionType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Selection stage configuration (Seleksi Pendaftaran) per registration period and study program.
 */
class AdmissionTrackSelection extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_selections';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_study_program_id',
        'ref_selection_type_id',
        'sequence_order',
        'weight_percentage',
        'start_date',
        'end_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_order' => 'integer',
            'weight_percentage' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Configure activity logging options for registration period selection stages.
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
     * Get the parent registration period track.
     *
     * @return BelongsTo<AdmissionTrack, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(AdmissionTrack::class, 'admission_track_id');
    }

    /**
     * Get the target study program for this selection stage.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
    }

    /**
     * Get the master selection type reference for this selection stage.
     *
     * @return BelongsTo<RefSelectionType, $this>
     */
    public function selectionType(): BelongsTo
    {
        return $this->belongsTo(RefSelectionType::class, 'ref_selection_type_id');
    }
}
