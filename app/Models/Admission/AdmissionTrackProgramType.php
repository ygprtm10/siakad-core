<?php

namespace App\Models\Admission;

use App\Models\Reference\RefProgramType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Program type configuration per admission registration period (SEVIMA ms_jenispilihan),
 * defining maximum and mandatory study program choices for each RefProgramType.
 */
class AdmissionTrackProgramType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_program_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_program_type_id',
        'max_program_choices',
        'mandatory_program_choices',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_program_choices' => 'integer',
            'mandatory_program_choices' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for registration period program types.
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
     * Get the master program type reference (e.g. IPA, IPS, IPC, RPL).
     *
     * @return BelongsTo<RefProgramType, $this>
     */
    public function programType(): BelongsTo
    {
        return $this->belongsTo(RefProgramType::class, 'ref_program_type_id');
    }
}
