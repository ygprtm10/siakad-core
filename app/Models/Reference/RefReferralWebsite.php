<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB Referral Websites (Referensi Website)
 * used to track external acquisition sources via ?ref= query parameters.
 */
class RefReferralWebsite extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_referral_websites';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'website_url',
    ];

    /**
     * Configure activity logging options for referral website references.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
