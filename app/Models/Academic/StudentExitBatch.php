<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Batch header record for collective student exits (Riwayat Kolektif Mahasiswa Keluar).
 */
class StudentExitBatch extends Model
{
    use LogsActivity;

    protected $table = 'student_exit_batches';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'total_students' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'batch_code',
        'exit_status',
        'sk_number',
        'sk_date',
        'exit_date',
        'notes',
        'total_students',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sk_date' => 'date',
            'exit_date' => 'date',
            'total_students' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return HasMany<StudentExit, $this>
     */
    public function exits(): HasMany
    {
        return $this->hasMany(StudentExit::class, 'student_exit_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
