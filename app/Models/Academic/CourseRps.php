<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Semester Learning Plan (RPS — Rencana Pembelajaran Semester) record linked 1:1 to a course.
 */
class CourseRps extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'course_rps';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'compiled_date',
        'description_id',
        'description_en',
        'objectives',
        'learning_materials',
        'primary_references',
        'secondary_references',
        'software_media',
        'hardware_media',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'compiled_date' => 'date',
        ];
    }

    /**
     * Configure activity logging options for course RPS records.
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
     * Get the owning course record.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }
}
