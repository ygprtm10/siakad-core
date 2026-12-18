<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Date-effective letter numbering configuration for a LetterTemplate
 * (Setting Penomoran Surat under Setting > Setting Persuratan).
 */
class LetterTemplateNumbering extends Model
{
    use LogsActivity;

    public const TYPE_MANUAL = 'manual';

    public const TYPE_AUTO = 'auto';

    /**
     * Supported numbering mode values.
     *
     * @var list<string>
     */
    public const NUMBERING_TYPES = [
        self::TYPE_MANUAL,
        self::TYPE_AUTO,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'letter_template_numberings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'letter_template_id',
        'numbering_type',
        'number_format',
        'last_sequence',
        'start_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'letter_template_id' => 'integer',
            'last_sequence' => 'integer',
            'start_date' => 'date',
        ];
    }

    /**
     * Configure activity logging options for letter numbering rules.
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
     * Get the parent letter template owning this numbering rule.
     *
     * @return BelongsTo<LetterTemplate, $this>
     */
    public function letterTemplate(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'letter_template_id');
    }

    /**
     * Return localized select options for numbering type.
     *
     * @return array<string, string>
     */
    public static function numberingTypeOptions(): array
    {
        return [
            self::TYPE_MANUAL => __('academic.letter_templates.numbering_types.manual'),
            self::TYPE_AUTO => __('academic.letter_templates.numbering_types.auto'),
        ];
    }

    /**
     * Resolve the localized label for this rule's numbering type.
     */
    public function getNumberingTypeLabelAttribute(): string
    {
        return self::numberingTypeOptions()[$this->numbering_type] ?? (string) $this->numbering_type;
    }

    /**
     * Determine whether this numbering rule uses automatic sequence generation.
     */
    public function isAutomatic(): bool
    {
        return $this->numbering_type === self::TYPE_AUTO;
    }
}
