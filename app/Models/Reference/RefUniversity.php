<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for external universities (Perguruan Tinggi) aligned with PDDikti PT codes.
 */
class RefUniversity extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_universities';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'address',
        'phone',
        'is_pmb_partner',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_pmb_partner' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for university references.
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
     * Get the study programs registered under this university.
     *
     * @return HasMany<RefUniversityStudyProgram, $this>
     */
    public function studyPrograms(): HasMany
    {
        return $this->hasMany(RefUniversityStudyProgram::class, 'ref_university_id');
    }
}
