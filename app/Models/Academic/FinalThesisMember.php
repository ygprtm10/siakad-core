<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Thesis member assignment (Dosen Pembimbing or Dosen Penguji) for a FinalThesis.
 */
class FinalThesisMember extends Model
{
    use LogsActivity;

    public const ROLE_SUPERVISOR = 'supervisor';

    public const ROLE_EXAMINER = 'examiner';

    protected $table = 'final_thesis_members';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => self::ROLE_SUPERVISOR,
        'sort_order' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_id',
        'employee_id',
        'role',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_id' => 'integer',
            'employee_id' => 'integer',
            'sort_order' => 'integer',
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
     * @return BelongsTo<FinalThesis, $this>
     */
    public function finalThesis(): BelongsTo
    {
        return $this->belongsTo(FinalThesis::class, 'final_thesis_id');
    }

    /**
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'employee_id')->withoutUnitScope();
    }
}
