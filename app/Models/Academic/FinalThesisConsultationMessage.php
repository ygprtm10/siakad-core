<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Consultation conversation message belonging to a FinalThesisSupervision.
 * Feeds Detail & Percakapan and printable Cetak > Semua Bimbingan.
 */
class FinalThesisConsultationMessage extends Model
{
    use LogsActivity;

    public const ROLE_STUDENT = 'student';

    public const ROLE_LECTURER = 'lecturer';

    public const ROLE_ADMIN = 'admin';

    protected $table = 'final_thesis_consultation_messages';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sender_role' => self::ROLE_STUDENT,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_supervision_id',
        'sender_role',
        'sender_name',
        'user_id',
        'message',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_supervision_id' => 'integer',
            'user_id' => 'integer',
            'sent_at' => 'datetime',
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
     * @return BelongsTo<FinalThesisSupervision, $this>
     */
    public function supervision(): BelongsTo
    {
        return $this->belongsTo(FinalThesisSupervision::class, 'final_thesis_supervision_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
