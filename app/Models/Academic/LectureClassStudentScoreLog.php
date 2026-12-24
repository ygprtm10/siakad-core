<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-component student score audit log entry powering Riwayat Nilai and
 * Riwayat Nilai per Komponen modal inside Kelas Kuliah > Nilai Perkuliahan.
 */
class LectureClassStudentScoreLog extends Model
{
    public const SOURCE_SIAKAD = 'SIAKAD';

    public const SOURCE_EXCEL = 'EXCEL';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_student_score_logs';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'source' => self::SOURCE_SIAKAD,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'lecture_class_enrollment_id',
        'lecture_class_evaluation_component_id',
        'previous_score',
        'new_score',
        'source',
        'changed_by',
        'changed_at',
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
            'lecture_class_enrollment_id' => 'integer',
            'lecture_class_evaluation_component_id' => 'integer',
            'previous_score' => 'decimal:2',
            'new_score' => 'decimal:2',
            'changed_by' => 'integer',
            'changed_at' => 'datetime',
        ];
    }

    /**
     * Get the owning lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the owning student enrollment.
     *
     * @return BelongsTo<LectureClassEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(LectureClassEnrollment::class, 'lecture_class_enrollment_id');
    }

    /**
     * Get the evaluation component whose score changed.
     *
     * @return BelongsTo<LectureClassEvaluationComponent, $this>
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(LectureClassEvaluationComponent::class, 'lecture_class_evaluation_component_id');
    }

    /**
     * Get the user who made the score change.
     *
     * @return BelongsTo<User, $this>
     */
    public function changedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
