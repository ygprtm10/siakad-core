<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;

class LectureClassAssignment extends Model
{
    public function lectureClass()
    {
        return $this->belongsTo(LectureClass::class)->withoutUnitScope();
    }

    public function submissions()
    {
        return $this->hasMany(AssignmentSubmission::class, 'assignment_id');
    }

    protected $fillable = ['title', 'instructions', 'due_at'];

    protected $casts = ['due_at' => 'datetime'];
}
