<?php

namespace App\Models\Reference;

use App\Models\Admission\AdmissionTrack;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB admission waves (Gelombang).
 */
class RefAdmissionWave extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_admission_waves';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
    ];

    /**
     * Configure activity logging options for admission wave references.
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
     * Get registration periods referencing this admission wave master record.
     *
     * @return HasMany<AdmissionTrack, $this>
     */
    public function admissionTracks(): HasMany
    {
        return $this->hasMany(AdmissionTrack::class, 'ref_admission_wave_id');
    }
}
