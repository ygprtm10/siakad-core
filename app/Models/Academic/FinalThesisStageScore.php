<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-thesis, per-stage, optional per-exam score record for a supervisor or examiner
 * against either the direct lecturer score ('direct') or a grade element ('elem_{id}').
 */
class FinalThesisStageScore extends Model
{
    use LogsActivity;

    public const ROLE_SUPERVISOR = 'supervisor';

    public const ROLE_EXAMINER = 'examiner';

    public const COMPONENT_KEY_DIRECT = 'direct';

    protected $table = 'final_thesis_stage_scores';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'component_key' => self::COMPONENT_KEY_DIRECT,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_id',
        'stage_key',
        'final_thesis_exam_id',
        'scorer_role',
        'employee_id',
        'component_key',
        'score',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_id' => 'integer',
            'final_thesis_exam_id' => 'integer',
            'employee_id' => 'integer',
            'score' => 'decimal:2',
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

    /**
     * @return BelongsTo<FinalThesisExam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(FinalThesisExam::class, 'final_thesis_exam_id');
    }

    /**
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'employee_id')->withoutUnitScope();
    }
}
