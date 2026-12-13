<?php

namespace App\Models\Admission;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Study program distribution configuration per admission registration period (quota, passing grade, and NIM prefix).
 */
class AdmissionTrackStudyProgram extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_study_programs';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_study_program_id',
        'choice_type',
        'quota',
        'passing_grade',
        'nim_prefix',
        'nim_sequence_digits',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'passing_grade' => 'decimal:2',
            'nim_sequence_digits' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for study program distributions.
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
     * Get the target study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
    }

    /**
     * Format study program display label in SEVIMA convention (e.g. "S1 - Teknik Informatika").
     */
    public function getFormattedProgramNameAttribute(): string
    {
        $program = $this->studyProgram;

        if ($program === null) {
            return '-';
        }

        return filled($program->degree_level)
            ? sprintf('%s - %s', $program->degree_level, $program->name)
            : (string) $program->name;
    }
}
