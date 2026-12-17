<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Read-only master reference for finance billing frequencies (Frekuensi).
 */
class FinFrequency extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'fin_frequencies';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'days_count',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days_count' => 'integer',
        ];
    }

    /**
     * Get transaction accounts billed under this frequency.
     *
     * @return HasMany<FinTransactionAccount, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(FinTransactionAccount::class, 'fin_frequency_id');
    }
}
