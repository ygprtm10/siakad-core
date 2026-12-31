<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-lecturer persisted activity and attendance discipline metrics belonging
 * to a LectureMonitoringSnapshot.
 */
class LectureMonitoringLecturerItem extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_monitoring_lecturer_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_monitoring_snapshot_id',
        'employee_id',
        'study_program_id',
        'lecturer_name',
        'metrics',
        'computed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_monitoring_snapshot_id' => 'integer',
            'employee_id' => 'integer',
            'study_program_id' => 'integer',
            'metrics' => 'array',
            'computed_at' => 'datetime',
        ];
    }

    /**
     * Get the owning monitoring snapshot.
     *
     * @return BelongsTo<LectureMonitoringSnapshot, $this>
     */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(LectureMonitoringSnapshot::class, 'lecture_monitoring_snapshot_id');
    }

    /**
     * Get the associated lecturer/employee record.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Get the optional homebase study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }
}
