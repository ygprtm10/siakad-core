<?php

namespace App\Models\Admission;

use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionRequirement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Registration requirement configuration (Syarat Pendaftaran) per registration period and requirement stage type.
 */
class AdmissionTrackRequirement extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_requirements';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_requirement_type_id',
        'ref_selection_requirement_id',
        'is_mandatory',
        'requires_upload',
        'document_count',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'requires_upload' => 'boolean',
            'document_count' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for registration period requirements.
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
     * Get the requirement type stage (e.g., Administrasi, Bidikmisi/KIP, Daftar Ulang).
     *
     * @return BelongsTo<RefRequirementType, $this>
     */
    public function requirementType(): BelongsTo
    {
        return $this->belongsTo(RefRequirementType::class, 'ref_requirement_type_id');
    }

    /**
     * Get the master selection requirement reference.
     *
     * @return BelongsTo<RefSelectionRequirement, $this>
     */
    public function selectionRequirement(): BelongsTo
    {
        return $this->belongsTo(RefSelectionRequirement::class, 'ref_selection_requirement_id');
    }
}
