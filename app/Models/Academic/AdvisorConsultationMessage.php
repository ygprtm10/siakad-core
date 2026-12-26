<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;

class AdvisorConsultationMessage extends Model
{
    protected $fillable = ['user_id', 'sender_role', 'body'];
}
