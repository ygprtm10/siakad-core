<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit log entry for grade changes, grade lock/unlock actions, grade whitening,
 * and evaluation composition updates on a LectureClass (powers Riwayat Nilai modal).
 */
class LectureClassGradeLog extends Model
{
    public const ACTION_MANUAL_INPUT = 'manual_input';

    public const ACTION_LOCK = 'lock';

    public const ACTION_UNLOCK = 'unlock';

    public const ACTION_PUBLISH = 'publish';

    public const ACTION_UNPUBLISH = 'unpublish';

    public const ACTION_EXCEL_IMPORT = 'excel_import';

    public const ACTION_WHITEN_FINAL = 'whiten_final';

    public const ACTION_WHITEN_ALL_FINAL = 'whiten_all_final';

    public const ACTION_WHITEN_COMPONENTS = 'whiten_components';

    public const ACTION_COMPOSITION_UPDATE = 'composition_update';

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_grade_logs';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'affected_count' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_id',
        'user_id',
        'action_type',
        'description',
        'affected_count',
        'metadata',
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
            'affected_count' => 'integer',
            'metadata' => 'array',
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
     * Get the user who performed the grading action.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
