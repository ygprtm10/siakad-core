<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Partner sponsoring discounts or scholarships.
 */
class FinPartner extends Model
{
    protected $fillable = ['name', 'city', 'phone', 'email', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(FinDiscount::class);
    }
}
