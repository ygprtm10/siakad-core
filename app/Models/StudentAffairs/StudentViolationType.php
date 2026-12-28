<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student Violation Type master model (Jenis Pelanggaran) under Kemahasiswaan > Pelanggaran.
 */
class StudentViolationType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_violation_types';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'min_point' => 0,
        'max_point' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'min_point',
        'max_point',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_point' => 'integer',
            'max_point' => 'integer',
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
     * @return HasMany<StudentViolationGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(StudentViolationGroup::class, 'student_violation_type_id');
    }

    /**
     * @return HasMany<StudentViolationSanction, $this>
     */
    public function sanctions(): HasMany
    {
        return $this->hasMany(StudentViolationSanction::class, 'student_violation_type_id');
    }

    /**
     * @return HasMany<StudentViolation, $this>
     */
    public function violations(): HasMany
    {
        return $this->hasMany(StudentViolation::class, 'student_violation_type_id');
    }
}
