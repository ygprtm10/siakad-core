<?php

namespace App\Models\Reference;

use App\Enums\WorkUnitLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Read-only hierarchical work unit mirror synchronized from CampusSettings, ref_faculties, and ref_study_programs.
 */
class RefWorkUnit extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'ref_work_units';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'short_name',
        'name_en',
        'parent_code',
        'unit_level',
        'ref_faculty_id',
        'ref_study_program_id',
        'is_academic',
        'is_active',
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
            'unit_level' => WorkUnitLevel::class,
            'is_academic' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the parent work unit via parent_code -> code reference.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_code', 'code');
    }

    /**
     * Get direct child work units referencing this unit's code.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_code', 'code')->orderBy('sort_order');
    }

    /**
     * Get the source faculty model when linked to a faculty or study program.
     *
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'ref_faculty_id');
    }

    /**
     * Get the source study program model when linked to a study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
    }

    /**
     * Build the indented tree display name with a parent chevron prefix for university/faculty nodes.
     */
    public function getTreeDisplayNameAttribute(): string
    {
        $level = $this->unit_level instanceof WorkUnitLevel
            ? $this->unit_level
            : WorkUnitLevel::tryFrom((string) $this->unit_level);

        $indent = str_repeat("\u{00A0}\u{00A0}\u{00A0}\u{00A0}", $level?->depth() ?? 0);
        $prefix = ($level?->isParentNode() ?? false) ? '▼ ' : '';

        return $indent.$prefix.$this->name;
    }

    /**
     * Build a concise option label for select dropdowns preserving hierarchy indentation.
     */
    public function getSelectOptionLabelAttribute(): string
    {
        $level = $this->unit_level instanceof WorkUnitLevel
            ? $this->unit_level
            : WorkUnitLevel::tryFrom((string) $this->unit_level);

        $indent = str_repeat('— ', $level?->depth() ?? 0);

        return sprintf('%s%s — %s', $indent, $this->code, $this->name);
    }
}
