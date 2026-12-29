<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master EDOM category (Kategori Edom) grouping lecturer evaluation questions
 * under SIM Akademik Perkuliahan > Kuesioner > Kategori Edom (ms-katedom).
 */
class EdomCategory extends Model
{
    use LogsActivity;

    protected $table = 'edom_categories';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sort_order',
        'name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return HasMany<QuestionnaireQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(QuestionnaireQuestion::class, 'edom_category_id');
    }
}
