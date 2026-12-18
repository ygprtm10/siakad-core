<?php

namespace App\Models\Academic;

use App\Models\User;
use App\Services\Academic\LetterTemplateService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Institutional announcement record managed under SIM Akademik Portal > Pengumuman
 * (SEVIMA list_berita / data_berita). Active and priority records are designed to be
 * consumed by Beranda > Berita and campus portals.
 */
class Announcement extends Model
{
    use LogsActivity;

    public const UNIT_TYPE_UNIVERSITY = 'university';

    public const UNIT_TYPE_FACULTY = 'faculty';

    public const UNIT_TYPE_STUDY_PROGRAM = 'study_program';

    /**
     * Supported hierarchy unit types matching LetterTemplate work-unit keys.
     *
     * @var list<string>
     */
    public const UNIT_TYPES = [
        self::UNIT_TYPE_UNIVERSITY,
        self::UNIT_TYPE_FACULTY,
        self::UNIT_TYPE_STUDY_PROGRAM,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'announcements';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'unit_type' => self::UNIT_TYPE_UNIVERSITY,
        'is_active' => true,
        'is_priority' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'author_id',
        'author_display',
        'unit_type',
        'unit_id',
        'title',
        'content',
        'image_path',
        'image_original_filename',
        'file_path',
        'file_original_filename',
        'is_active',
        'is_priority',
        'published_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'author_id' => 'integer',
            'unit_id' => 'integer',
            'is_active' => 'boolean',
            'is_priority' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Clean up replaced or deleted announcement banner images and PDF attachments on the public disk.
     */
    protected static function booted(): void
    {
        static::updating(static function (self $announcement): void {
            if ($announcement->isDirty('image_path')) {
                self::deletePublicFile($announcement->getOriginal('image_path'));
            }

            if ($announcement->isDirty('file_path')) {
                self::deletePublicFile($announcement->getOriginal('file_path'));
            }
        });

        static::deleted(static function (self $announcement): void {
            self::deletePublicFile($announcement->image_path);
            self::deletePublicFile($announcement->file_path);
        });
    }

    /**
     * Configure activity logging options for announcements.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the user who authored this announcement, if available.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Get the configured recipient roles for this announcement.
     *
     * @return HasMany<AnnouncementRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(AnnouncementRecipient::class, 'announcement_id')
            ->orderBy('id');
    }

    /**
     * Resolve the composite unit key ("{unit_type}:{unit_id}") for form state binding.
     */
    public function getUnitKeyAttribute(): ?string
    {
        if (blank($this->unit_type) || $this->unit_id === null) {
            return null;
        }

        return LetterTemplateService::buildUnitKey((string) $this->unit_type, (int) $this->unit_id);
    }

    /**
     * Resolve the human-readable University / Faculty / Study Program label dynamically.
     */
    public function getUnitLabelAttribute(): string
    {
        if (blank($this->unit_type) || $this->unit_id === null) {
            return '-';
        }

        return app(LetterTemplateService::class)->resolveUnitLabel(
            (string) $this->unit_type,
            (int) $this->unit_id,
        );
    }

    /**
     * Return the public URL for the uploaded announcement banner image only when it exists on disk.
     */
    public function getImageUrlAttribute(): ?string
    {
        $path = trim((string) ($this->image_path ?? ''));

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Return the public URL for the uploaded PDF attachment only when it exists on disk.
     */
    public function getFileUrlAttribute(): ?string
    {
        $path = trim((string) ($this->file_path ?? ''));

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Resolve a display-friendly filename for the uploaded banner image.
     */
    public function getImageDisplayNameAttribute(): ?string
    {
        if (filled($this->image_original_filename)) {
            return (string) $this->image_original_filename;
        }

        if (filled($this->image_path)) {
            return basename((string) $this->image_path);
        }

        return null;
    }

    /**
     * Resolve a display-friendly filename for the uploaded PDF attachment.
     */
    public function getFileDisplayNameAttribute(): ?string
    {
        if (filled($this->file_original_filename)) {
            return (string) $this->file_original_filename;
        }

        if (filled($this->file_path)) {
            return basename((string) $this->file_path);
        }

        return null;
    }

    /**
     * Format an authenticated user as "username - Full Name" for author_display snapshots.
     */
    public static function formatAuthorDisplay(?User $user): ?string
    {
        if (! $user instanceof User) {
            return null;
        }

        $username = trim((string) ($user->username ?? ''));
        $name = trim((string) ($user->name ?? ''));

        if ($username !== '' && $name !== '') {
            return sprintf('%s - %s', $username, $name);
        }

        if ($name !== '') {
            return $name;
        }

        return $username !== '' ? $username : null;
    }

    /**
     * Format a timestamp in localized short-month SEVIMA format (e.g. "14 Agu 2026, 15:04:31").
     */
    public static function formatDisplayDateTime(?CarbonInterface $dateTime): string
    {
        if ($dateTime === null) {
            return '-';
        }

        return $dateTime
            ->copy()
            ->locale(app()->getLocale())
            ->translatedFormat('j M Y, H:i:s');
    }

    /**
     * Safely delete a file path from the public disk when present.
     */
    private static function deletePublicFile(mixed $path): void
    {
        $normalized = is_string($path) ? trim($path) : '';

        if ($normalized !== '' && Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }
}
