<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Recipient audience role entry for an institutional announcement
 * (SIM Akademik Portal > Pengumuman — Penerima Pengumuman).
 */
class AnnouncementRecipient extends Model
{
    public const ROLE_STUDENT = 'student';

    public const ROLE_LECTURER = 'lecturer';

    public const ROLE_STAFF = 'staff';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_APPLICANT = 'applicant';

    /**
     * The table associated with the model.
     */
    protected $table = 'announcement_recipients';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'announcement_id',
        'recipient_role',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'announcement_id' => 'integer',
        ];
    }

    /**
     * Get the parent announcement record.
     *
     * @return BelongsTo<Announcement, $this>
     */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class, 'announcement_id');
    }

    /**
     * Return centralized localized recipient role options.
     *
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return [
            self::ROLE_STUDENT => __('academic.announcements.recipient_roles.student'),
            self::ROLE_LECTURER => __('academic.announcements.recipient_roles.lecturer'),
            self::ROLE_STAFF => __('academic.announcements.recipient_roles.staff'),
            self::ROLE_ADMIN => __('academic.announcements.recipient_roles.admin'),
            self::ROLE_APPLICANT => __('academic.announcements.recipient_roles.applicant'),
        ];
    }

    /**
     * Resolve the localized label for this recipient role.
     */
    public function getRoleLabelAttribute(): string
    {
        return self::roleOptions()[$this->recipient_role] ?? (string) $this->recipient_role;
    }
}
