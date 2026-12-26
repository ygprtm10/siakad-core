<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-thesis uploaded supporting file and validation state for a FinalThesisExamRequirement.
 */
class FinalThesisRequirementCheck extends Model
{
    use LogsActivity;

    protected $table = 'final_thesis_requirement_checks';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_validated' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_id',
        'final_thesis_exam_requirement_id',
        'file_path',
        'original_filename',
        'is_validated',
        'validated_at',
        'validated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_id' => 'integer',
            'final_thesis_exam_requirement_id' => 'integer',
            'is_validated' => 'boolean',
            'validated_at' => 'date',
            'validated_by' => 'integer',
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
     * @return BelongsTo<FinalThesisExamRequirement, $this>
     */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(FinalThesisExamRequirement::class, 'final_thesis_exam_requirement_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
