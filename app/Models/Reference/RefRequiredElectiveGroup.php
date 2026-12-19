<?php

namespace App\Models\Reference;

use App\Models\Academic\CurriculumMandatoryElectiveGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for required elective course groups
 * (Grup MK Wajib Pilihan / ms-grupmk), kept distinct from RefCourseGroup (ms-kelompokmk).
 */
class RefRequiredElectiveGroup extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_required_elective_groups';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Configure activity logging options for required elective groups.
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
     * Get curriculum mandatory elective course group mappings referencing this group.
     *
     * @return HasMany<CurriculumMandatoryElectiveGroup, $this>
     */
    public function mandatoryElectiveMappings(): HasMany
    {
        return $this->hasMany(CurriculumMandatoryElectiveGroup::class, 'course_group_id');
    }
}
