<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical reference model for hierarchical structural positions (Jabatan Struktural / ms-jabstruktural).
 */
class RefStructuralPosition extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_structural_positions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'code',
        'name',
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
            'parent_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Configure activity logging options for structural positions.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Parent structural position in the hierarchy.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Direct child structural positions ordered by sort order and code.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('code');
    }

    /**
     * Compute nesting depth in the parent chain with cycle protection.
     */
    public function getNestingDepthAttribute(): int
    {
        $depth = 0;
        $visited = [];

        if ($this->getKey() !== null) {
            $visited[] = (int) $this->getKey();
        }

        $current = $this;

        while ($current->parent_id !== null && $depth < 10) {
            $parentId = (int) $current->parent_id;

            if (in_array($parentId, $visited, true)) {
                break;
            }

            $visited[] = $parentId;
            $parent = $current->relationLoaded('parent')
                ? $current->getRelation('parent')
                : $current->parent()->first();

            if (! $parent instanceof self) {
                $depth++;
                break;
            }

            $depth++;
            $current = $parent;
        }

        return $depth;
    }

    /**
     * Format the position name with non-breaking indentation and a subtle hierarchy marker.
     */
    public function getIndentedNameAttribute(): string
    {
        $depth = $this->nesting_depth;

        if ($depth <= 0) {
            return (string) $this->name;
        }

        $indent = str_repeat("\u{00A0}\u{00A0}\u{00A0}\u{00A0}", $depth - 1);

        return sprintf("%s\u{00A0}\u{00A0}↳ %s", $indent, (string) $this->name);
    }

    /**
     * Collect all descendant IDs to prevent circular parent selection during edits.
     *
     * @return list<int>
     */
    public function getDescendantIds(): array
    {
        if ($this->getKey() === null) {
            return [];
        }

        $descendants = [];
        $queue = [(int) $this->getKey()];
        $visited = [(int) $this->getKey()];

        while ($queue !== []) {
            $childIds = static::query()
                ->whereIn('parent_id', $queue)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $queue = [];

            foreach ($childIds as $childId) {
                if (in_array($childId, $visited, true)) {
                    continue;
                }

                $visited[] = $childId;
                $descendants[] = $childId;
                $queue[] = $childId;
            }
        }

        return $descendants;
    }

    /**
     * Compute the next sequential sort order value.
     */
    public static function nextSortOrder(): int
    {
        return (int) (static::query()->max('sort_order') ?? 0) + 1;
    }
}
