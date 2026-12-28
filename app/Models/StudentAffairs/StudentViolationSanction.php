<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student Violation Sanction master model (Sanksi Pelanggaran) under Kemahasiswaan > Pelanggaran.
 */
class StudentViolationSanction extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_violation_sanctions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_violation_type_id',
        'name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_violation_type_id' => 'integer',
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
     * @return HasMany<StudentViolation, $this>
     */
    public function violations(): HasMany
    {
        return $this->hasMany(StudentViolation::class, 'student_violation_sanction_id');
    }
}
