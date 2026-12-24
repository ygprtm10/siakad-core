<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit trail entry for grade composition additions, edits, and curriculum resets
 * on a LectureClass (powers Histori Komposisi Nilai Kelas).
 */
class LectureClassCompositionHistory extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_composition_histories';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'action_label',
        'user_id',
        'old_data',
        'new_data',
        'recorded_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_id' => 'integer',
            'user_id' => 'integer',
            'old_data' => 'array',
            'new_data' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * Get the owning lecture class.
     *
     * @return BelongsTo<LectureClass, $this>
     */
    public function lectureClass(): BelongsTo
    {
        return $this->belongsTo(LectureClass::class, 'lecture_class_id')->withoutUnitScope();
    }

    /**
     * Get the user who changed the grade composition.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
