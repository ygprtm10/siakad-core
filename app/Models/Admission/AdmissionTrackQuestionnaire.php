<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Custom questionnaire question attached to an admission registration period.
 */
class AdmissionTrackQuestionnaire extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_questionnaires';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'question',
        'is_required',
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
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for period questionnaires.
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
}
