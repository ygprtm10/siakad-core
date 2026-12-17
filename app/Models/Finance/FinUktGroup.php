<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

/**
 * A tuition group used by the finance tariff references.
 */
class FinUktGroup extends Model
{
    protected $fillable = [
        'code',
        'name',
        'is_kip_kuliah',
    ];

    protected function casts(): array
    {
        return [
            'is_kip_kuliah' => 'boolean',
        ];
    }
}
