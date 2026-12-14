<?php

namespace App\Models\Admission;

use App\Models\Reference\RefProgramType;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Selection weight composition (Komposisi Seleksi) per registration period, selection type, and program type.
 */
class AdmissionTrackSelectionComposition extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_selection_compositions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_selection_type_id',
        'ref_program_type_id',
        'ref_selection_composition_id',
        'weight_percentage',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight_percentage' => 'decimal:2',
        ];
    }

    /**
     * Configure activity logging options for registration period selection compositions.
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
     * Get the master selection type reference.
     *
     * @return BelongsTo<RefSelectionType, $this>
     */
    public function selectionType(): BelongsTo
    {
        return $this->belongsTo(RefSelectionType::class, 'ref_selection_type_id');
    }

    /**
     * Get the master program type reference.
     *
     * @return BelongsTo<RefProgramType, $this>
     */
    public function programType(): BelongsTo
    {
        return $this->belongsTo(RefProgramType::class, 'ref_program_type_id');
    }

    /**
     * Get the master selection composition component reference.
     *
     * @return BelongsTo<RefSelectionComposition, $this>
     */
    public function selectionComposition(): BelongsTo
    {
        return $this->belongsTo(RefSelectionComposition::class, 'ref_selection_composition_id');
    }
}
