<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Answer choice option belonging to a master SPMB questionnaire question.
 */
class RefQuestionnaireAnswer extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_questionnaire_answers';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_questionnaire_question_id',
        'code',
        'answer_text',
        'points',
        'sort_order',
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
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for questionnaire answers.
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
     * Get the parent questionnaire question.
     *
     * @return BelongsTo<RefQuestionnaireQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(RefQuestionnaireQuestion::class, 'ref_questionnaire_question_id');
    }
}
