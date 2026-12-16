<?php

namespace App\Models\Reference;

use App\Models\Academic\CourseClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for campus classrooms (Ruang Kuliah / ms-ruang).
 */
class RefClassroom extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_classrooms';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'capacity' => 40,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_work_unit_id',
        'code',
        'name',
        'location',
        'capacity',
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
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for classrooms.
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
     * Get the owning work unit for this classroom.
     *
     * @return BelongsTo<RefWorkUnit, $this>
     */
    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(RefWorkUnit::class, 'ref_work_unit_id');
    }

    /**
     * Get course classes scheduled in this classroom.
     *
     * @return HasMany<CourseClass, $this>
     */
    public function courseClasses(): HasMany
    {
        return $this->hasMany(CourseClass::class, 'ref_classroom_id')->withoutUnitScope();
    }
}
