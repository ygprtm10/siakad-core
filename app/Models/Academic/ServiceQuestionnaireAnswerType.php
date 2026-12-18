<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Reusable answer scale / type for SIM Akademik service questionnaires (Jenis Jawaban).
 */
class ServiceQuestionnaireAnswerType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'service_questionnaire_answer_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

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
     * Get ordered answer options for this answer type.
     *
     * @return HasMany<ServiceQuestionnaireAnswerOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(ServiceQuestionnaireAnswerOption::class, 'answer_type_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get service questionnaires that use this answer type.
     *
     * @return HasMany<ServiceQuestionnaire, $this>
     */
    public function questionnaires(): HasMany
    {
        return $this->hasMany(ServiceQuestionnaire::class, 'answer_type_id');
    }
}
