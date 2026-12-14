<?php

namespace App\Models\Admission;

use App\Enums\SelectionPassingStatus;
use App\Models\Reference\RefSelectionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-applicant selection stage score, composition breakdown, and passing decision record.
 */
class AdmissionApplicantSelection extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_applicant_selections';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_applicant_id',
        'ref_selection_type_id',
        'exam_number',
        'score',
        'composition_scores',
        'passing_status',
        'document_path',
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
            'score' => 'decimal:2',
            'composition_scores' => 'array',
            'passing_status' => SelectionPassingStatus::class,
        ];
    }

    /**
     * Configure activity logging options for applicant selection scores.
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
     * Get the applicant who owns this selection record.
     *
     * @return BelongsTo<Applicant, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class, 'admission_applicant_id');
    }

    /**
     * Get the master selection type reference for this stage.
     *
     * @return BelongsTo<RefSelectionType, $this>
     */
    public function selectionType(): BelongsTo
    {
        return $this->belongsTo(RefSelectionType::class, 'ref_selection_type_id');
    }

    /**
     * Build a concise human-readable summary of composition scores for table rendering.
     */
    public function getFormattedCompositionsAttribute(): string
    {
        $items = $this->composition_scores;

        if (! is_array($items) || $items === []) {
            return '-';
        }

        $lines = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['composition_name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $weight = isset($item['weight']) ? number_format((float) $item['weight'], 0) : '0';
            $score = isset($item['score']) && $item['score'] !== '' ? number_format((float) $item['score'], 2) : '-';

            $lines[] = sprintf('%s (%s%%): %s', $name, $weight, $score);
        }

        return $lines !== [] ? implode(' | ', $lines) : '-';
    }
}
