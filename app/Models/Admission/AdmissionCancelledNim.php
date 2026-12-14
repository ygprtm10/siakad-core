<?php

namespace App\Models\Admission;

use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Cancelled NIM archive record (SEVIMA ms_batalnim) allowing NIM reuse until explicitly deleted.
 */
class AdmissionCancelledNim extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_cancelled_nims';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_study_program_id',
        'nim',
        'cancelled_by',
    ];

    /**
     * Configure activity logging options for cancelled NIM records.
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
     * Get the registration period track associated with this cancelled NIM.
     *
     * @return BelongsTo<AdmissionTrack, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(AdmissionTrack::class, 'admission_track_id');
    }

    /**
     * Get the study program associated with this cancelled NIM.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
    }

    /**
     * Get the staff user who cancelled this NIM, if recorded.
     *
     * @return BelongsTo<User, $this>
     */
    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Format the study program label for table rendering.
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
