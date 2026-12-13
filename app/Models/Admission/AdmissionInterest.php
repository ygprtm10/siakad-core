<?php

namespace App\Models\Admission;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Stores prospective student interest leads captured when an admission track is closed.
 */
class AdmissionInterest extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_interests';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'full_name',
        'whatsapp_number',
        'email',
        'birth_date',
        'school_origin',
        'degree_level',
        'planned_entry_year',
        'first_study_program_id',
        'second_study_program_id',
        'consent_given',
        'is_contacted',
        'contacted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'consent_given' => 'boolean',
            'is_contacted' => 'boolean',
            'contacted_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for prospective interest leads.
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
     * Get the admission track this prospective student expressed interest in.
     *
     * @return BelongsTo<AdmissionTrack, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(AdmissionTrack::class, 'admission_track_id');
    }

    /**
     * Get the prospective student's first study program preference.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function firstStudyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'first_study_program_id')->withoutUnitScope();
    }

    /**
     * Get the prospective student's second study program preference.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function secondStudyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'second_study_program_id')->withoutUnitScope();
    }
}
