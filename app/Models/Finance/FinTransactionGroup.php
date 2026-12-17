<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference for finance transaction groups (Kelompok) scoped to a transaction type.
 */
class FinTransactionGroup extends Model
{
    use LogsActivity;

    public const USER_TYPE_STUDENT = 'student';

    public const USER_TYPE_APPLICANT = 'applicant';

    /**
     * The table associated with the model.
     */
    protected $table = 'fin_transaction_groups';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'fin_transaction_type_id',
        'code',
        'name',
        'user_type',
    ];

    /**
     * Configure activity logging options for transaction groups.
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
     * Get localized user type options for forms and table formatting.
     *
     * @return array<string, string>
     */
    public static function userTypeOptions(): array
    {
        return [
            self::USER_TYPE_STUDENT => __('finance.transaction_references.user_types.student'),
            self::USER_TYPE_APPLICANT => __('finance.transaction_references.user_types.applicant'),
        ];
    }

    /**
     * Get the parent transaction type.
     *
     * @return BelongsTo<FinTransactionType, $this>
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(FinTransactionType::class, 'fin_transaction_type_id');
    }

    /**
     * Get transaction accounts belonging to this group.
     *
     * @return HasMany<FinTransactionAccount, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(FinTransactionAccount::class, 'fin_transaction_group_id');
    }
}
