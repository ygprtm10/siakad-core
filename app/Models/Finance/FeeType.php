<?php

namespace App\Models\Finance;

use App\Enums\FeeBlockingStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master finance fee component type (e.g., admission form, re-registration, tuition).
 */
class FeeType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'finance_fee_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'blocking_stage',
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
            'blocking_stage' => FeeBlockingStage::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for fee types.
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
     * Get invoices issued under this fee type.
     *
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'fee_type_id');
    }

    /**
     * Get tariff schedules defined for this fee type.
     *
     * @return HasMany<FeeSchedule, $this>
     */
    public function feeSchedules(): HasMany
    {
        return $this->hasMany(FeeSchedule::class, 'fee_type_id');
    }
}
