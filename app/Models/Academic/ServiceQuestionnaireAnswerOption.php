<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Individual scored answer option belonging to a service questionnaire answer type (Daftar Jawaban).
 */
class ServiceQuestionnaireAnswerOption extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'service_questionnaire_answer_options';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'answer_type_id',
        'sort_order',
        'label',
        'score',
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
            'score' => 'decimal:2',
        ];
    }

    /**
     * Get the parent answer type.
     *
     * @return BelongsTo<ServiceQuestionnaireAnswerType, $this>
     */
    public function answerType(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestionnaireAnswerType::class, 'answer_type_id');
    }

    /**
     * Format the numeric score cleanly without unnecessary trailing decimal zeroes.
     */
    public function getFormattedScoreAttribute(): string
    {
        if ($this->score === null) {
            return '0';
        }

        return rtrim(rtrim(number_format((float) $this->score, 2, '.', ''), '0'), '.');
    }
}
