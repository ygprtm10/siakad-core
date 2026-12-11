<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Config-driven rule defining maximum SKS credits allowed based on previous semester GPA (IPS).
 */
class CreditRule extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_credit_rules';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'min_gpa',
        'max_gpa',
        'max_credits',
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
            'min_gpa' => 'decimal:2',
            'max_gpa' => 'decimal:2',
            'max_credits' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for credit rules.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Scope query to active credit rules.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
