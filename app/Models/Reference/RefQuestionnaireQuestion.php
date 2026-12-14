<?php

namespace App\Models\Reference;

use App\Enums\QuestionnaireAnswerType;
use App\Models\Admission\AdmissionTrackQuestionnaire;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB Questionnaire Questions (Pertanyaan Kuesioner)
 * under Referensi > Pelengkap.
 */
class RefQuestionnaireQuestion extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_questionnaire_questions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'question',
        'points',
        'answer_type',
        'is_required',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
            'answer_type' => QuestionnaireAnswerType::class,
            'is_required' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for questionnaire question references.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get answer options belonging to this questionnaire question.
     *
     * @return HasMany<RefQuestionnaireAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(RefQuestionnaireAnswer::class, 'ref_questionnaire_question_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get registration period questionnaire assignments referencing this master question.
     *
     * @return HasMany<AdmissionTrackQuestionnaire, $this>
     */
    public function trackQuestionnaires(): HasMany
    {
        return $this->hasMany(AdmissionTrackQuestionnaire::class, 'ref_questionnaire_question_id');
    }

    /**
     * Format the question display label as "{code} - {question}".
     */
    public function getFormattedLabelAttribute(): string
    {
        return sprintf('%s - %s', $this->code, $this->question);
    }
}
