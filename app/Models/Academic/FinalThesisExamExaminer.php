<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Pivot model linking examiners (Dosen Penguji) to a FinalThesisExam attempt.
 */
class FinalThesisExamExaminer extends Model
{
    use LogsActivity;

    protected $table = 'final_thesis_exam_examiners';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_exam_id',
        'employee_id',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_exam_id' => 'integer',
            'employee_id' => 'integer',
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
