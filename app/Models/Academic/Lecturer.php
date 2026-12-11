<?php

namespace App\Models\Academic;

use App\Models\Concerns\HasUnitScope;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Academic lecturer master record supporting NIDN/NUPTK, homebase study program, teaching, and PA advising.
 */
class Lecturer extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_lecturers';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'homebase_program_id',
        'nidn',
        'nuptk',
        'full_name',
        'front_title',
        'back_title',
        'national_id_number',
        'email',
        'phone',
        'is_active',
        'feeder_id',
        'feeder_assignment_id',
        'feeder_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Return the column used for study program unit scope filtering.
     */
    public function getUnitScopeColumn(): string
    {
        return 'homebase_program_id';
    }

    /**
     * Configure activity logging options for lecturers.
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
     * Build the formatted display name including front and back academic titles.
     */
    public function getDisplayNameAttribute(): string
    {
        $parts = array_filter([
            filled($this->front_title) ? trim((string) $this->front_title) : null,
            trim((string) $this->full_name),
        ]);

        $name = implode(' ', $parts);

        if (filled($this->back_title)) {
            $name .= ', '.trim((string) $this->back_title);
        }

        return $name;
    }

    /**
     * Get the authentication user account linked to this lecturer.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the lecturer's homebase study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function homebaseProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'homebase_program_id')->withoutUnitScope();
    }

    /**
     * Get students advised by this lecturer as Academic Advisor (PA).
     *
     * @return HasMany<Student, $this>
     */
    public function advisedStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'advisor_lecturer_id')->withoutUnitScope();
    }

    /**
     * Get class teaching assignment pivot records for this lecturer.
     *
     * @return HasMany<ClassLecturer, $this>
     */
    public function classAssignments(): HasMany
    {
        return $this->hasMany(ClassLecturer::class, 'lecturer_id');
    }

    /**
     * Get course classes assigned to this lecturer.
     *
     * @return BelongsToMany<CourseClass, $this>
     */
    public function courseClasses(): BelongsToMany
    {
        return $this->belongsToMany(
            CourseClass::class,
            'academic_class_lecturers',
            'lecturer_id',
            'course_class_id',
        )
            ->withoutUnitScope()
            ->withPivot(['is_primary', 'credit_allocation', 'planned_meetings', 'actual_meetings', 'feeder_id', 'feeder_synced_at'])
            ->withTimestamps();
    }

    /**
     * Get thesis supervision logs recorded by this lecturer.
     *
     * @return HasMany<FinalProjectLog, $this>
     */
    public function finalProjectLogs(): HasMany
    {
        return $this->hasMany(FinalProjectLog::class, 'lecturer_id');
    }
}
