<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Dynamic Frequently Asked Question (FAQ) entry managed by PMB staff for the public storefront.
 */
class AdmissionFaq extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_faqs';

    /**
     * Supported category identifiers for PMB FAQs.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'General',
        'Registration',
        'Credentials',
        'Payment',
        'Selection',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'question',
        'answer',
        'category',
        'sort_order',
        'is_published',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for admission FAQs.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Scope query to published FAQ entries ordered by sort_order ascending.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublishedOrdered(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
