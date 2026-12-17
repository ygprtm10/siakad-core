<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Read-only master reference for finance transaction types (DEP, PAY, INV).
 */
class FinTransactionType extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'fin_transaction_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'number_format',
    ];

    /**
     * Get formatted options as "{code} - {name}" keyed by ID for select controls.
     *
     * @return array<int, string>
     */
    public static function selectOptions(): array
    {
        return self::query()
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (self $type): array => [
                $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
            ])
            ->all();
    }

    /**
     * Get the transaction groups belonging to this transaction type.
     *
     * @return HasMany<FinTransactionGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(FinTransactionGroup::class, 'fin_transaction_type_id');
    }
}
