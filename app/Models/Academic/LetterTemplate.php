<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Official correspondence .docx letter template record managed under SIM Akademik
 * Setting > Setting Persuratan (list-templatesurat).
 */
class LetterTemplate extends Model
{
    use LogsActivity;

    public const MODULE_SIAKAD = 'siakad';

    public const PAGE_ACTIVE_STUDENT_LETTER = 'surat_keterangan_aktif';

    public const UNIT_TYPE_UNIVERSITY = 'university';

    public const UNIT_TYPE_FACULTY = 'faculty';

    public const UNIT_TYPE_STUDY_PROGRAM = 'study_program';

    /**
     * Supported hierarchy unit types for correspondence templates.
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
    protected $table = 'letter_templates';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'module',
        'page_file',
        'unit_type',
        'unit_id',
        'name',
        'file_path',
        'original_filename',
        'copied_from_template_id',
        'description',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_id' => 'integer',
            'copied_from_template_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for letter templates.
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
     * Get the source template this record was copied from, if any.
     *
     * @return BelongsTo<self, $this>
     */
    public function copiedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'copied_from_template_id');
    }

    /**
     * Get child templates copied from this record.
     *
     * @return HasMany<self, $this>
     */
    public function copies(): HasMany
    {
        return $this->hasMany(self::class, 'copied_from_template_id');
    }

    /**
     * Get numbering rules configured for this template, newest effective date first.
     *
     * @return HasMany<LetterTemplateNumbering, $this>
     */
    public function numberings(): HasMany
    {
        return $this->hasMany(LetterTemplateNumbering::class, 'letter_template_id')
            ->orderByDesc('start_date')
            ->orderByDesc('id');
    }

    /**
     * Return localized module select options.
     *
     * @return array<string, string>
     */
    public static function moduleOptions(): array
    {
        return [
            self::MODULE_SIAKAD => __('academic.letter_templates.modules.siakad'),
        ];
    }

    /**
     * Return localized page-file select options.
     *
     * @return array<string, string>
     */
    public static function pageFileOptions(): array
    {
        return [
            self::PAGE_ACTIVE_STUDENT_LETTER => __('academic.letter_templates.page_files.surat_keterangan_aktif'),
        ];
    }

    /**
     * Resolve the composite unit key ("{unit_type}:{unit_id}") for form state binding.
     */
    public function getUnitKeyAttribute(): ?string
    {
        if (blank($this->unit_type) || $this->unit_id === null) {
            return null;
        }

        return sprintf('%s:%d', $this->unit_type, (int) $this->unit_id);
    }

    /**
     * Resolve the localized label for the template's module.
     */
    public function getModuleLabelAttribute(): string
    {
        return self::moduleOptions()[$this->module] ?? (string) $this->module;
    }

    /**
     * Resolve the localized label for the template's page file.
     */
    public function getPageFileLabelAttribute(): string
    {
        return self::pageFileOptions()[$this->page_file] ?? (string) $this->page_file;
    }
}
