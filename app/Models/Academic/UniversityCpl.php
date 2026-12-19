<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master University-level General Learning Outcome (CPL Umum) available for mapping
 * onto Study Program CPLs.
 */
class UniversityCpl extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'university_cpls';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'target_score' => 70.00,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'description_id',
        'description_en',
        'target_score',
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
            'target_score' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options.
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
     * Get study program CPLs mapped to this university CPL.
     *
     * @return HasMany<StudyProgramCpl, $this>
     */
    public function studyProgramCpls(): HasMany
    {
        return $this->hasMany(StudyProgramCpl::class, 'university_cpl_id');
    }
}
