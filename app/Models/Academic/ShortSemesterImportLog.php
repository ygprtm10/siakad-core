<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit log row recording each Excel import execution on
 * Perkuliahan > Semester Pendek > Buka Mata Kuliah dan Kelas.
 */
class ShortSemesterImportLog extends Model
{
    protected $table = 'short_semester_import_logs';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'duration_seconds' => 0,
        'total_rows' => 0,
        'success_count' => 0,
        'failed_count' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'started_at',
        'finished_at',
        'duration_seconds',
        'total_rows',
        'success_count',
        'failed_count',
        'notes',
        'error_details',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_seconds' => 'integer',
            'total_rows' => 'integer',
            'success_count' => 'integer',
            'failed_count' => 'integer',
            'error_details' => 'array',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
