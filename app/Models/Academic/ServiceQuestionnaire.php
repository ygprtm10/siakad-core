<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master service questionnaire definition (Daftar Kuesioner Layanan).
 */
class ServiceQuestionnaire extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'service_questionnaires';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'answer_type_id',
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
     * Get the answer type / rating scale linked to this questionnaire.
     *
     * @return BelongsTo<ServiceQuestionnaireAnswerType, $this>
     */
    public function answerType(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestionnaireAnswerType::class, 'answer_type_id');
    }

    /**
     * Get ordered questions belonging to this questionnaire.
     *
     * @return HasMany<ServiceQuestionnaireQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ServiceQuestionnaireQuestion::class, 'questionnaire_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Get academic periods that reference this service questionnaire.
     *
     * @return HasMany<AcademicPeriod, $this>
     */
    public function academicPeriods(): HasMany
    {
        return $this->hasMany(AcademicPeriod::class, 'service_questionnaire_id');
    }
}
