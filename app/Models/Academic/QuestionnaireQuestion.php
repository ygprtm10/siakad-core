<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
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
        'is_essay' => false,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'education_level_id',
        'edom_category_id',
        'category',
        'question_type',
        'question_text',
        'sort_order',
        'is_essay',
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
            'education_level_id' => 'integer',
            'edom_category_id' => 'integer',
            'sort_order' => 'integer',
            'is_essay' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Keep legacy question_type and category string synchronized with is_essay & edom_category_id
     * so Kelas Kuliah > Rekap Kuesioner stays seamlessly aligned.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $question): void {
            if ($question->isDirty('is_essay')) {
                $question->question_type = $question->is_essay ? self::TYPE_OPEN : self::TYPE_SCALE;
            } elseif ($question->isDirty('question_type')) {
                $question->is_essay = $question->question_type === self::TYPE_OPEN;
            }

            if ($question->edom_category_id !== null && ($question->isDirty('edom_category_id') || blank($question->category))) {
                $categoryName = EdomCategory::query()
                    ->whereKey($question->edom_category_id)
                    ->value('name');

                if (is_string($categoryName) && trim($categoryName) !== '') {
                    $question->category = mb_substr(trim($categoryName), 0, 60);
                }
            }
        });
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
     * Get the university education level (Tk. Pendidikan) this question belongs to.
     *
     * @return BelongsTo<RefUniversityEducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(RefUniversityEducationLevel::class, 'education_level_id');
    }

    /**
     * Get the normalized EDOM category (Kategori Edom) this question belongs to.
     *
     * @return BelongsTo<EdomCategory, $this>
     */
    public function edomCategory(): BelongsTo
    {
        return $this->belongsTo(EdomCategory::class, 'edom_category_id');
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
