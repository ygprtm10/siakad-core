<?php

namespace App\Models\Admission;

use App\Models\Reference\RefProgramType;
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
        'ref_program_type_id',
        'choice_type',
        'quota',
        'passing_grade',
        'nim_prefix',
        'nim_sequence_digits',
        'nim_last_sequence',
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
            'nim_last_sequence' => 'integer',
        ];
    }

    /**
     * Auto-sync choice_type string column from the relational RefProgramType master record on save.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $distribution): void {
            if ($distribution->ref_program_type_id !== null && ($distribution->isDirty('ref_program_type_id') || blank($distribution->choice_type))) {
                $programType = RefProgramType::query()->find($distribution->ref_program_type_id);

                if ($programType !== null) {
                    $distribution->choice_type = $programType->code;
                }

                return;
            }

            if ($distribution->ref_program_type_id === null && filled($distribution->choice_type)) {
                $matchedProgramType = RefProgramType::query()
                    ->where('code', $distribution->choice_type)
                    ->orWhere('name', $distribution->choice_type)
                    ->first();

                if ($matchedProgramType !== null) {
                    $distribution->ref_program_type_id = $matchedProgramType->getKey();
                }
            }
        });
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
     * Get the master program type reference associated with this study program distribution.
     *
     * @return BelongsTo<RefProgramType, $this>
     */
    public function programType(): BelongsTo
    {
        return $this->belongsTo(RefProgramType::class, 'ref_program_type_id');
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
