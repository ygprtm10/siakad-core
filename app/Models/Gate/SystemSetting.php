<?php

namespace App\Models\Gate;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Throwable;

/**
 * Key-value application setting stored in system_settings across 7 SEVIMA groups
 * with optional at-rest encryption and dynamic input type metadata.
 */
class SystemSetting extends Model
{
    use LogsActivity;

    public const GROUP_UNIVERSITY = 'university';

    public const GROUP_SPMB = 'spmb';

    public const GROUP_PAGE = 'page';

    public const GROUP_EMAIL = 'email';

    public const GROUP_APPLICATION = 'application';

    public const GROUP_PLUGIN = 'plugin';

    public const GROUP_LABEL = 'label';

    public const INPUT_TEXT = 'text';

    public const INPUT_RICH_TEXT = 'rich_text';

    public const INPUT_BOOLEAN = 'boolean';

    public const INPUT_SELECT = 'select';

    public const INPUT_SECRET = 'secret';

    /**
     * Ordered list of valid setting group identifiers.
     *
     * @var list<string>
     */
    public const GROUPS = [
        self::GROUP_UNIVERSITY,
        self::GROUP_SPMB,
        self::GROUP_PAGE,
        self::GROUP_EMAIL,
        self::GROUP_APPLICATION,
        self::GROUP_PLUGIN,
        self::GROUP_LABEL,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'system_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'group',
        'key',
        'name',
        'value',
        'input_type',
        'options',
        'is_encrypted',
        'work_unit_code',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_encrypted' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure Spatie activity logging for system settings changes.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('settings')
            ->logOnly(['group', 'key', 'name', 'value', 'work_unit_code'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Redact encrypted setting values before persisting activity log payloads.
     */
    public function tapActivity(Activity $activity, string $eventName): void
    {
        if (! $this->is_encrypted) {
            return;
        }

        $changes = $activity->attribute_changes?->toArray() ?? [];

        if (isset($changes['attributes']['value']) && filled($changes['attributes']['value'])) {
            $changes['attributes']['value'] = '[REDACTED]';
        }

        if (isset($changes['old']['value']) && filled($changes['old']['value'])) {
            $changes['old']['value'] = '[REDACTED]';
        }

        $activity->attribute_changes = collect($changes);
    }

    /**
     * Retrieve the plain-text value, transparently decrypting encrypted entries.
     */
    public function getDecryptedValue(): ?string
    {
        if ($this->value === null || $this->value === '') {
            return $this->value;
        }

        if (! $this->is_encrypted) {
            return (string) $this->value;
        }

        try {
            return Crypt::decryptString((string) $this->value);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Format the stored value cleanly for Filament table column presentation.
     */
    public function formatValueForDisplay(): string
    {
        if ($this->input_type === self::INPUT_SECRET || $this->is_encrypted) {
            return filled($this->value) ? '••••••••••••••••' : '-';
        }

        $raw = $this->value;

        if ($this->input_type === self::INPUT_BOOLEAN) {
            if ($raw === null || $raw === '') {
                return '-';
            }

            $truthy = in_array(strtolower(trim((string) $raw)), ['1', 'true', 'yes', 'ya'], true);

            return $truthy
                ? __('gate.system_settings.boolean.yes')
                : __('gate.system_settings.boolean.no');
        }

        if ($raw === null || trim((string) $raw) === '') {
            return '-';
        }

        if ($this->input_type === self::INPUT_SELECT) {
            $options = is_array($this->options) ? $this->options : [];

            return (string) ($options[(string) $raw] ?? $raw);
        }

        if ($this->input_type === self::INPUT_RICH_TEXT) {
            $spacedHtml = (string) preg_replace('/<(\/?(?:p|div|h[1-6]|li|tr|td|th|br|hr)\b[^>]*)>/i', ' ', (string) $raw);
            $plainText = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($spacedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

            return $plainText !== '' ? Str::limit($plainText, 120) : '-';
        }

        return Str::limit((string) $raw, 120);
    }
}
