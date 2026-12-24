<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student response row to a lecturer evaluation questionnaire question
 * for a specific LectureClass, assigned lecturer (Employee), and class enrollment.
 */
class LectureClassQuestionnaireAnswer extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_questionnaire_answers';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'employee_id',
        'lecture_class_enrollment_id',
        'questionnaire_question_id',
        'score',
        'answer_text',
        'submitted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_id' => 'integer',
            'employee_id' => 'integer',
            'lecture_class_enrollment_id' => 'integer',
            'questionnaire_question_id' => 'integer',
            'score' => 'integer',
            'submitted_at' => 'datetime',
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
     * Get the parent lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the evaluated teaching lecturer (Employee backed by academic_lecturers).
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Get the responding student's class enrollment record.
     *
     * @return BelongsTo<LectureClassEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(LectureClassEnrollment::class, 'lecture_class_enrollment_id');
    }

    /**
     * Get the questionnaire question being answered.
     *
     * @return BelongsTo<QuestionnaireQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionnaireQuestion::class, 'questionnaire_question_id');
    }
}
