<?php

namespace App\Models\Admission;

use App\Enums\RequirementVerificationStatus;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-applicant selection requirement verification record storing uploaded file,
 * selected option, verification decision, and awarded requirement/choice points.
 */
class AdmissionApplicantRequirement extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_applicant_requirements';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_applicant_id',
        'ref_requirement_type_id',
        'ref_selection_requirement_id',
        'file_path',
        'selected_option',
        'verification_status',
        'requirement_points',
        'choice_points',
        'notes',
        'verified_by',
        'verified_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verification_status' => RequirementVerificationStatus::class,
            'requirement_points' => 'decimal:2',
            'choice_points' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for applicant selection requirement verifications.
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
     * Get the applicant who submitted this requirement.
     *
     * @return BelongsTo<Applicant, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class, 'admission_applicant_id');
    }

    /**
     * Get the requirement stage type (e.g., ADM, BM, DFU, PRT, UKT).
     *
     * @return BelongsTo<RefRequirementType, $this>
     */
    public function requirementType(): BelongsTo
    {
        return $this->belongsTo(RefRequirementType::class, 'ref_requirement_type_id');
    }

    /**
     * Get the master selection requirement reference item.
     *
     * @return BelongsTo<RefSelectionRequirement, $this>
     */
    public function selectionRequirement(): BelongsTo
    {
        return $this->belongsTo(RefSelectionRequirement::class, 'ref_selection_requirement_id');
    }

    /**
     * Get the staff user who verified this requirement, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Compute the combined requirement and choice points awarded for this item.
     */
    public function getTotalScoreAttribute(): float
    {
        return round((float) $this->requirement_points + (float) $this->choice_points, 2);
    }
}
