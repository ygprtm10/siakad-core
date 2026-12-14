<?php

namespace App\Models\Admission;

use App\Models\Reference\RefQuestionnaireQuestion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Questionnaire question attached to an admission registration period.
 */
class AdmissionTrackQuestionnaire extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_questionnaires';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_questionnaire_question_id',
        'question',
        'is_required',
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
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Synchronize question text and required flag from master RefQuestionnaireQuestion on save.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $item): void {
            if ($item->sort_order === null) {
                $item->sort_order = 1;
            }

            if ($item->ref_questionnaire_question_id !== null && ($item->isDirty('ref_questionnaire_question_id') || blank($item->question))) {
                $masterQuestion = RefQuestionnaireQuestion::query()->find($item->ref_questionnaire_question_id);

                if ($masterQuestion !== null) {
                    $item->question = $masterQuestion->question;

                    if (! $item->isDirty('is_required')) {
                        $item->is_required = (bool) $masterQuestion->is_required;
                    }
                }
            }
        });
    }

    /**
     * Configure activity logging options for period questionnaires.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the parent registration period track.
     *
     * @return BelongsTo<AdmissionTrack, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(AdmissionTrack::class, 'admission_track_id');
    }

    /**
     * Get the master questionnaire question reference linked to this period row.
     *
     * @return BelongsTo<RefQuestionnaireQuestion, $this>
     */
    public function questionnaireQuestion(): BelongsTo
    {
        return $this->belongsTo(RefQuestionnaireQuestion::class, 'ref_questionnaire_question_id');
    }

    /**
     * Format the display question text as "{code} - {question}" when linked to a master question.
     */
    public function getFormattedQuestionAttribute(): string
    {
        $master = $this->questionnaireQuestion;

        if ($master !== null) {
            return sprintf('%s - %s', $master->code, $master->question);
        }

        return (string) $this->question;
    }
}
