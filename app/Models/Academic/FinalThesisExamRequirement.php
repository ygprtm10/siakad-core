<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master exam requirement checklist item per final thesis stage (e.g. Sidang Skripsi).
 */
class FinalThesisExamRequirement extends Model
{
    use LogsActivity;

    protected $table = 'final_thesis_exam_requirements';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_required' => true,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'stage_name',
        'name',
        'description',
        'is_required',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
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
     * @return HasMany<FinalThesisRequirementCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(FinalThesisRequirementCheck::class, 'final_thesis_exam_requirement_id');
    }
}
