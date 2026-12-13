<?php

namespace App\Models\Reference;

use App\Models\Admission\AdmissionTrack;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB admission tracks (Jalur Pendaftaran).
 */
class RefAdmissionTrack extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_admission_tracks';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'ref_registration_type_id',
        'description',
        'track_group',
    ];

    /**
     * Configure activity logging options for admission track references.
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
     * Get the Neo Feeder registration type associated with this track reference.
     *
     * @return BelongsTo<RegistrationType, $this>
     */
    public function registrationType(): BelongsTo
    {
        return $this->belongsTo(RegistrationType::class, 'ref_registration_type_id');
    }

    /**
     * Get registration periods referencing this admission track master record.
     *
     * @return HasMany<AdmissionTrack, $this>
     */
    public function admissionTracks(): HasMany
    {
        return $this->hasMany(AdmissionTrack::class, 'ref_admission_track_id');
    }
}
