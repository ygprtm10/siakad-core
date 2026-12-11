<?php

namespace App\Models\Finance;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Structured scholarship and KIP-K discount scheme mapped to Neo Feeder financing codes.
 */
class Scholarship extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'finance_scholarships';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'feeder_financing_code',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'discount_value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for scholarships.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('finance')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Calculate the discount amount for a given gross fee amount.
     */
    public function calculateDiscount(float $grossAmount): float
    {
        if ($grossAmount <= 0) {
            return 0.0;
        }

        $value = (float) $this->discount_value;

        $discount = match ($this->discount_type) {
            DiscountType::Percentage => round($grossAmount * ($value / 100), 2),
            DiscountType::Fixed => round($value, 2),
        };

        return min($grossAmount, max(0.0, $discount));
    }
}
