<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ordered question row belonging to a service questionnaire (Daftar Pertanyaan).
 */
class ServiceQuestionnaireQuestion extends Model
{
    public const TYPE_CHOICE = 'choice';

    public const TYPE_ESSAY = 'essay';

    /**
     * The table associated with the model.
     */
    protected $table = 'service_questionnaire_questions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'questionnaire_id',
        'category_id',
        'sort_order',
        'question_text',
        'question_type',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Return localized selectable question types (Pilihan / Uraian).
     *
     * @return array<string, string>
     */
    public static function questionTypeOptions(): array
    {
        return [
            self::TYPE_CHOICE => __('academic.service_questionnaires.question_types.choice'),
            self::TYPE_ESSAY => __('academic.service_questionnaires.question_types.essay'),
        ];
    }

    /**
     * Get the parent questionnaire.
     *
     * @return BelongsTo<ServiceQuestionnaire, $this>
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestionnaire::class, 'questionnaire_id');
    }

    /**
     * Get the question category.
     *
     * @return BelongsTo<ServiceQuestionnaireCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestionnaireCategory::class, 'category_id');
    }
}
