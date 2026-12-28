<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Competition Rank reference (Peringkat: Juara 1, Juara 2, Juara 3).
 */
class StudentActivityRank extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'student_activity_ranks';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<StudentActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(StudentActivity::class, 'student_activity_rank_id');
    }
}
