<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Read-only system reference for Student Activity & Achievement Types
 * (Jenis Aktivitas dan Prestasi: AK, K, PKM).
 */
class StudentActivityType extends Model
{
    public const CODE_STUDENT_ACTIVITY = 'AK';

    public const CODE_COMPETITION = 'K';

    public const CODE_PKM = 'PKM';

    /**
     * The table associated with the model.
     */
    protected $table = 'student_activity_types';

    /**
     * The primary key associated with the table.
     */
    protected $primaryKey = 'code';

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = false;

    /**
     * The data type of the primary key.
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

    /**
     * @return HasMany<StudentActivityGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(StudentActivityGroup::class, 'activity_type_code', 'code')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<StudentActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(StudentActivity::class, 'activity_type_code', 'code');
    }
}
