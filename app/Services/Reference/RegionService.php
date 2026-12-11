<?php

namespace App\Services\Reference;

use App\Enums\RegionLevel;
use App\Models\Reference\Region;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Provides cached hierarchical lookups for Neo Feeder regions.
 */
class RegionService
{
    private const CACHE_TTL_SECONDS = 3600;

    private const VERSION_CACHE_KEY = 'ref_regions:cache_version';

    /**
     * Fetch regions filtered by optional parent ID, level, and search term.
     *
     * @return Collection<int, array{id: int, feeder_region_id: string, parent_id: int|null, name: string, level: string}>
     */
    public function listByParent(?int $parentId = null, ?string $level = null, ?string $search = null): Collection
    {
        $version = $this->cacheVersion();
        $normalizedLevel = $level !== null && $level !== '' ? strtolower(trim($level)) : 'all';
        $normalizedSearch = $search !== null && trim($search) !== '' ? strtolower(trim($search)) : '';

        $cacheKey = sprintf(
            'ref_regions:v%d:parent_%s:level_%s:q_%s',
            $version,
            $parentId === null ? 'root' : (string) $parentId,
            $normalizedLevel,
            md5($normalizedSearch),
        );

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($parentId, $level, $normalizedSearch): Collection {
            $query = Region::query()
                ->select(['id', 'feeder_region_id', 'parent_id', 'name', 'level'])
                ->orderBy('name');

            if ($parentId !== null) {
                $query->where('parent_id', $parentId);
            } elseif ($level === null || $level === '') {
                $query->whereNull('parent_id');
            }

            if ($level !== null && RegionLevel::tryFrom($level) !== null) {
                $query->where('level', $level);
            }

            if ($normalizedSearch !== '') {
                $query->where('name', 'like', '%'.$normalizedSearch.'%');
            }

            return $query->get()->map(static fn (Region $region): array => [
                'id' => $region->id,
                'feeder_region_id' => $region->feeder_region_id,
                'parent_id' => $region->parent_id,
                'name' => $region->name,
                'level' => $region->level instanceof RegionLevel ? $region->level->value : (string) $region->level,
            ]);
        });
    }

    /**
     * Invalidate all cached region query entries by incrementing the cache version.
     */
    public function clearCache(?int $parentId = null): void
    {
        $nextVersion = $this->cacheVersion() + 1;
        Cache::forever(self::VERSION_CACHE_KEY, $nextVersion);
    }

    /**
     * Get the current region cache version number.
     */
    private function cacheVersion(): int
    {
        return (int) Cache::get(self::VERSION_CACHE_KEY, 1);
    }
}
