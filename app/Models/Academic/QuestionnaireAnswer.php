<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Period- and education-level-scoped lecturer evaluation answer scale option (Daftar Jawaban)
 * under SIM Akademik Perkuliahan > Kuesioner > Daftar Jawaban (ms-jawabanangket).
 */
class QuestionnaireAnswer extends Model
{
    use LogsActivity;

    protected $table = 'questionnaire_answers';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
        'score' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'education_level_id',
        'sort_order',
        'label',
        'score',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'education_level_id' => 'integer',
            'sort_order' => 'integer',
            'score' => 'integer',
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
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return BelongsTo<RefUniversityEducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(RefUniversityEducationLevel::class, 'education_level_id');
    }
}
