<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Compact static EDOM (Course Evaluation) Likert 1-5 question item with bilingual Indonesian/English prompts.
 */
class EvaluationQuestion extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'academic_evaluation_questions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'question_id_text',
        'question_en_text',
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
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the question prompt in the requested or active application locale.
     */
    public function getLocalizedText(?string $locale = null): string
    {
        $resolvedLocale = $locale ?? app()->getLocale();

        return $resolvedLocale === 'en'
            ? (string) $this->question_en_text
            : (string) $this->question_id_text;
    }

    /**
     * Scope query to active evaluation questions ordered by sort_order.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActiveOrdered(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
