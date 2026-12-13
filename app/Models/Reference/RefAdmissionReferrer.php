<?php

namespace App\Models\Reference;

use App\Models\Admission\Applicant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB Admission Referrers (Pemberi Rekomendasi)
 * tracking referral codes and referred applicants.
 */
class RefAdmissionReferrer extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_admission_referrers';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'ref_school_id',
        'referral_code',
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Normalize referral codes to trimmed uppercase on save.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $referrer): void {
            if (filled($referrer->referral_code)) {
                $referrer->referral_code = Str::upper(trim((string) $referrer->referral_code));
            }
        });
    }

    /**
     * Configure activity logging options for referrer references.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the associated origin school for this referrer, if any.
     *
     * @return BelongsTo<RefSchool, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(RefSchool::class, 'ref_school_id');
    }

    /**
     * Get all applicants who registered using this referrer's code.
     *
     * @return HasMany<Applicant, $this>
     */
    public function applicants(): HasMany
    {
        return $this->hasMany(Applicant::class, 'ref_admission_referrer_id');
    }

    /**
     * Scope query to active referrers.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
