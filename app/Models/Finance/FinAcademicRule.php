<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

/**
 * System activity used for automatic billing and academic clearance.
 */
class FinAcademicRule extends Model
{
    protected $fillable = ['code', 'name', 'is_event', 'is_academic_rule'];

    protected function casts(): array
    {
        return [
            'is_event' => 'boolean',
            'is_academic_rule' => 'boolean',
        ];
    }
}
