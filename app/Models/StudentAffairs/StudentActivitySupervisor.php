<?php

namespace App\Models\StudentAffairs;

use App\Models\Academic\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Responsible Lecturer / Supervisor (Penanggung Jawab) assigned to a StudentActivity.
 */
class StudentActivitySupervisor extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'student_activity_supervisors';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_activity_id',
        'employee_id',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_activity_id' => 'integer',
            'employee_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StudentActivity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(StudentActivity::class, 'student_activity_id');
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }
}
