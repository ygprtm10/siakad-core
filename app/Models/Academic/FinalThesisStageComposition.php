<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-thesis and per-stage grading composition storing evaluator role weights,
 * per-lecturer portions, and assessment components for supervisors and examiners.
 */
class FinalThesisStageComposition extends Model
{
    use LogsActivity;

    public const STAGE_KEY_LATEST_EXAM = 'latest_exam';

    protected $table = 'final_thesis_stage_compositions';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stage_key' => self::STAGE_KEY_LATEST_EXAM,
        'supervisor_role_weight' => 0.00,
        'examiner_role_weight' => 0.00,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_id',
        'stage_key',
        'supervisor_role_weight',
        'examiner_role_weight',
        'supervisor_portions',
        'examiner_portions',
        'supervisor_components',
        'examiner_components',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_id' => 'integer',
            'supervisor_role_weight' => 'decimal:2',
            'examiner_role_weight' => 'decimal:2',
            'supervisor_portions' => 'array',
            'examiner_portions' => 'array',
            'supervisor_components' => 'array',
            'examiner_components' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<FinalThesis, $this>
     */
    public function finalThesis(): BelongsTo
    {
        return $this->belongsTo(FinalThesis::class, 'final_thesis_id');
    }
}
