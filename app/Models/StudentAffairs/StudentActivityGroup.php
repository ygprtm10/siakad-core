<?php

namespace App\Models\StudentAffairs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Hierarchical Student Activity Group (Kelompok Aktivitas) organized as a
 * self-referencing parent-child tree scoped by activity_type_code.
 */
class StudentActivityGroup extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'student_activity_groups';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'depth' => 0,
        'sort_order' => 1,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'activity_type_code',
        'parent_id',
        'name',
        'name_en',
        'points',
        'is_active',
        'depth',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'points' => 'integer',
            'is_active' => 'boolean',
            'depth' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('student_affairs')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<StudentActivityType, $this>
     */
    public function activityType(): BelongsTo
    {
        return $this->belongsTo(StudentActivityType::class, 'activity_type_code', 'code');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<StudentActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(StudentActivity::class, 'student_activity_group_id');
    }

    /**
     * Collect all descendant group IDs recursively to prevent circular parent assignment.
     *
     * @return list<int>
     */
    public function getDescendantIds(): array
    {
        $all = self::query()
            ->select(['id', 'parent_id'])
            ->get()
            ->groupBy(static fn (self $item): int => (int) ($item->parent_id ?? 0));

        $descendants = [];
        $queue = [(int) $this->getKey()];
        $visited = [(int) $this->getKey() => true];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            $children = $all->get($currentId);

            if ($children === null) {
                continue;
            }

            foreach ($children as $child) {
                $childId = (int) $child->getKey();
                if (isset($visited[$childId])) {
                    continue;
                }

                $visited[$childId] = true;
                $descendants[] = $childId;
                $queue[] = $childId;
            }
        }

        return $descendants;
    }

    /**
     * Display name with visual hierarchical prefix for nested sub-groups.
     */
    public function getIndentedNameAttribute(): string
    {
        $depth = max(0, (int) $this->depth);

        if ($depth === 0) {
            return (string) $this->name;
        }

        $prefix = str_repeat('— ', $depth).'↳ ';

        return $prefix.$this->name;
    }

    /**
     * Formatted option label: "[{typeCode}] {name} ({points} Poin)".
     */
    public function getDisplayOptionLabelAttribute(): string
    {
        $points = (int) ($this->points ?? 0);

        return sprintf(
            '[%s] %s (%d %s)',
            (string) $this->activity_type_code,
            (string) $this->name,
            $points,
            __('student_activity.units.points'),
        );
    }
}
