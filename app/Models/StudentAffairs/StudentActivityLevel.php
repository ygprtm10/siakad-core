<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Achievement / Activity Level reference (Tingkat Prestasi).
 */
class StudentActivityLevel extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'student_activity_levels';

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
        return $this->hasMany(StudentActivity::class, 'student_activity_level_id');
    }
}
