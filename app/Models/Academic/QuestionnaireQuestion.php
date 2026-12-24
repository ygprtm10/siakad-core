<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Period-scoped lecturer evaluation questionnaire question (scale or open-ended)
 * consumed by Kelas Kuliah > Rekap Kuesioner and future Perkuliahan > Kuesioner.
 */
class QuestionnaireQuestion extends Model
{
    use LogsActivity;

    public const TYPE_SCALE = 'scale';

    public const TYPE_OPEN = 'open';

    /**
     * The table associated with the model.
     */
    protected $table = 'questionnaire_questions';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'question_type' => self::TYPE_SCALE,
        'sort_order' => 1,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'category',
        'question_type',
        'question_text',
        'sort_order',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the academic period this question belongs to.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get submitted student answers for this question.
     *
     * @return HasMany<LectureClassQuestionnaireAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(LectureClassQuestionnaireAnswer::class, 'questionnaire_question_id');
    }
}
