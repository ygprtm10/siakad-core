<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Neo Feeder-compatible master reference model for education levels (Jenjang Pendidikan).
 */
class RefEducationLevel extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_education_levels';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
        'is_higher_education' => false,
        'is_postgraduate' => false,
        'is_rpl_eligible' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'name_en',
        'sort_order',
        'is_higher_education',
        'is_postgraduate',
        'is_rpl_eligible',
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
            'is_higher_education' => 'boolean',
            'is_postgraduate' => 'boolean',
            'is_rpl_eligible' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for education level references.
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
     * Get the institution types belonging to this education level.
     *
     * @return HasMany<RefInstitutionType, $this>
     */
    public function institutionTypes(): HasMany
    {
        return $this->hasMany(RefInstitutionType::class, 'ref_education_level_id');
    }

    /**
     * Get external university study programs belonging to this education level.
     *
     * @return HasMany<RefUniversityStudyProgram, $this>
     */
    public function universityStudyPrograms(): HasMany
    {
        return $this->hasMany(RefUniversityStudyProgram::class, 'ref_education_level_id');
    }
}
