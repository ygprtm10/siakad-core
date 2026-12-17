<?php

namespace App\Models\Finance;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinVoucher extends Model
{
    protected $fillable = [
        'code',
        'name',
        'start_period_id',
        'end_period_id',
        'expired_at',
        'nominal_amount',
        'budget_amount',
        'realized_amount',
    ];

    protected function casts(): array
    {
        return [
            'expired_at' => 'date',
            'nominal_amount' => 'decimal:2',
            'budget_amount' => 'decimal:2',
            'realized_amount' => 'decimal:2',
        ];
    }

    public function getDisplayLabelAttribute(): string
    {
        return "{$this->name} - {$this->code}";
    }

    public function startPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'start_period_id');
    }

    public function endPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'end_period_id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(FinVoucherRule::class);
    }
}
