<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for PDDikti/SEVIMA supervising institutions
 * (Ministries, LPNK agencies, and LLDIKTI Wilayah I–XVI).
 */
class RefSupervisingInstitution extends Model
{
    use LogsActivity;

    public const CATEGORY_MINISTRY = 'ministry';

    public const CATEGORY_AGENCY = 'agency';

    public const CATEGORY_LLDIKTI = 'lldikti';

    /**
     * Valid supervising institution category identifiers.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_MINISTRY,
        self::CATEGORY_AGENCY,
        self::CATEGORY_LLDIKTI,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_supervising_institutions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'category',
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
     * Configure activity logging options for supervising institution changes.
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
     * Scope query to active supervising institutions only.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Return localized category options keyed by canonical category identifier.
     *
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_MINISTRY => __('academic.university_profile.supervising_categories.ministry'),
            self::CATEGORY_AGENCY => __('academic.university_profile.supervising_categories.agency'),
            self::CATEGORY_LLDIKTI => __('academic.university_profile.supervising_categories.lldikti'),
        ];
    }
}
