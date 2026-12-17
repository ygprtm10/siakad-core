<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference for finance transaction accounts / billable fee items (Akun Transaksi).
 */
class FinTransactionAccount extends Model
{
    use LogsActivity;

    public const NEOFEEDER_ENTRY_FEE = 'entry_fee';

    public const NEOFEEDER_SEMESTER_FEE = 'semester_fee';

    public const NEOFEEDER_NOT_REPORTED = 'not_reported';

    public const EVENT_REGISTRATION = 'registration';

    public const EVENT_SELECTION = 'selection';

    public const EVENT_REREGISTRATION = 'reregistration';

    public const EVENT_LEAVE_REQUEST = 'leave_request';

    public const EVENT_GRADUATION = 'graduation';

    /**
     * The table associated with the model.
     */
    protected $table = 'fin_transaction_accounts';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'fin_transaction_group_id',
        'neofeeder_fee_type',
        'fin_frequency_id',
        'auto_event',
        'applies_to_student',
        'applies_to_applicant',
        'generate_lecture',
        'use_edufin',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'applies_to_student' => 'boolean',
            'applies_to_applicant' => 'boolean',
            'generate_lecture' => 'boolean',
            'use_edufin' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for transaction accounts.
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
     * Get localized Neo Feeder fee type options.
     *
     * @return array<string, string>
     */
    public static function neofeederFeeTypeOptions(): array
    {
        return [
            self::NEOFEEDER_ENTRY_FEE => __('finance.transaction_references.neofeeder_fee_types.entry_fee'),
            self::NEOFEEDER_SEMESTER_FEE => __('finance.transaction_references.neofeeder_fee_types.semester_fee'),
            self::NEOFEEDER_NOT_REPORTED => __('finance.transaction_references.neofeeder_fee_types.not_reported'),
        ];
    }

    /**
     * Include saved events even when they are no longer billing triggers.
     *
     * @return array<string, string>
     */
    public static function autoEventOptions(): array
    {
        $events = FinAcademicRule::query()
            ->where('is_event', true)
            ->orderBy('name')
            ->pluck('name', 'name');

        $saved = static::query()
            ->whereNotNull('auto_event')
            ->where('auto_event', '!=', '')
            ->distinct()
            ->orderBy('auto_event')
            ->pluck('auto_event', 'auto_event')
            ->filter(static fn (string $event): bool => filled($event));

        $labels = static::legacyEventLabels();

        return $events->union($saved->map(static fn (string $event): string => $labels[$event] ?? $event))->all();
    }

    /**
     * @return array<string, string>
     */
    public static function legacyEventLabels(): array
    {
        return [
            self::EVENT_REGISTRATION => __('finance.transaction_references.auto_events.registration'),
            self::EVENT_SELECTION => __('finance.transaction_references.auto_events.selection'),
            self::EVENT_REREGISTRATION => __('finance.transaction_references.auto_events.reregistration'),
            self::EVENT_LEAVE_REQUEST => __('finance.transaction_references.auto_events.leave_request'),
            self::EVENT_GRADUATION => __('finance.transaction_references.auto_events.graduation'),
        ];
    }

    /**
     * Get the transaction group for this account.
     *
     * @return BelongsTo<FinTransactionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(FinTransactionGroup::class, 'fin_transaction_group_id');
    }

    /**
     * Get the billing frequency for this account.
     *
     * @return BelongsTo<FinFrequency, $this>
     */
    public function frequency(): BelongsTo
    {
        return $this->belongsTo(FinFrequency::class, 'fin_frequency_id');
    }
}
