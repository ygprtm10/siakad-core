<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Generated exam participant assignment with seat number for a LectureClassExam.
 */
class LectureClassExamParticipant extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_exam_participants';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_exam_id',
        'lecture_class_enrollment_id',
        'seat_number',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_exam_id' => 'integer',
            'lecture_class_enrollment_id' => 'integer',
            'seat_number' => 'integer',
        ];
    }

    /**
     * Get the owning exam schedule.
     *
     * @return BelongsTo<LectureClassExam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(LectureClassExam::class, 'lecture_class_exam_id');
    }

    /**
     * Get the enrolled student record.
     *
     * @return BelongsTo<LectureClassEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(LectureClassEnrollment::class, 'lecture_class_enrollment_id');
    }
}
