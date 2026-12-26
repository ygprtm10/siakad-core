<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;

class AssignmentSubmission extends Model
{
    protected $fillable = ['student_id', 'answer'];

    public function assignment()
    {
        return $this->belongsTo(LectureClassAssignment::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class)->withoutUnitScope();
    }
}
