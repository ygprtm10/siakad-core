<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;

class LectureClassAssignment extends Model
{
    protected $fillable = ['title', 'instructions', 'due_at'];

    protected $casts = ['due_at' => 'datetime'];
}
