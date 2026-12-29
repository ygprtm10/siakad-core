<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;

/**
 * Strictly read-only PDDIKTI Neo Feeder reference model for Achievement Types (Jenis Prestasi:
 * 1 Sains, 2 Seni, 3 Olahraga, 9 Lain-lain).
 */
class StudentAchievementType extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'student_achievement_types';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'code';

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = false;

    /**
     * The data type of the primary key ID.
     */
    protected $keyType = 'string';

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
}
