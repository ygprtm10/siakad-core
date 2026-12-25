<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consultation conversation message (Rekap Percakapan Bimbingan) under a ThesisProposalSupervision.
 */
class ThesisProposalConsultationMessage extends Model
{
    public const ROLE_STUDENT = 'student';

    public const ROLE_LECTURER = 'lecturer';

    public const ROLE_ADMIN = 'admin';

    protected $table = 'thesis_proposal_consultation_messages';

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
        'thesis_proposal_supervision_id',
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
            'thesis_proposal_supervision_id' => 'integer',
            'user_id' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ThesisProposalSupervision, $this>
     */
    public function supervision(): BelongsTo
    {
        return $this->belongsTo(ThesisProposalSupervision::class, 'thesis_proposal_supervision_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
