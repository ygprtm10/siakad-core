<?php

namespace App\Models\StudentAffairs;

use App\Models\Reference\RefEducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student Violation Group master model (Kelompok Pelanggaran) scoped to a violation type and education level.
 */
class StudentViolationGroup extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_violation_groups';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'points' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_violation_type_id',
        'education_level_id',
        'name',
        'points',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_violation_type_id' => 'integer',
            'education_level_id' => 'integer',
            'points' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('student_affairs')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<StudentViolationType, $this>
     */
    public function violationType(): BelongsTo
    {
        return $this->belongsTo(StudentViolationType::class, 'student_violation_type_id');
    }

    /**
     * @return BelongsTo<RefEducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(RefEducationLevel::class, 'education_level_id');
    }

    /**
     * @return HasMany<StudentViolation, $this>
     */
    public function violations(): HasMany
    {
        return $this->hasMany(StudentViolation::class, 'student_violation_group_id');
    }
}
