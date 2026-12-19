<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Graduate Profile (PL — Profil Lulusan) scoped to a StudyProgramCurriculum.
 */
class StudyProgramGraduateProfile extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'study_program_graduate_profiles';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_curriculum_id',
        'code',
        'name',
        'description_id',
        'description_en',
        'profession',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'study_program_curriculum_id' => 'integer',
            'sort_order' => 'integer',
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
     * Get the owning study program curriculum.
     *
     * @return BelongsTo<StudyProgramCurriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(StudyProgramCurriculum::class, 'study_program_curriculum_id')->withoutUnitScope();
    }
}
